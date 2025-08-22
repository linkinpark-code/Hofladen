<?php
require __DIR__.'/../lib/db.php';
require __DIR__.'/../lib/auth.php';
require_login();

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = []; // [product_id => ['qty'=>x,'price'=>y,'tax'=>z,'name'=>..., 'unit'=>...]]
$cart = &$_SESSION['cart'];

function find_products(PDO $pdo, string $q): array {
  $sql = "SELECT p.*, c.name AS category
          FROM products p
          LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.sku LIKE :q1
             OR p.name LIKE :q2
             OR c.name LIKE :q3
          ORDER BY p.name
          LIMIT 20";
  $stmt = $pdo->prepare($sql);
  $like = '%'.$q.'%';
  $stmt->execute([
    ':q1' => $like,
    ':q2' => $like,
    ':q3' => $like,
  ]);
  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function add_to_cart(&$cart, $row, $qty) {
  $pid = $row['id'];
  if (!isset($cart[$pid])) {
    $cart[$pid] = [
      'name'=>$row['name'],
      'sku'=>$row['sku'],
      'unit'=>$row['unit'],
      'price'=> (float)$row['price_gross'],
      'tax'=> (float)$row['tax_rate'],
      'qty'=>0
    ];
  }
  $cart[$pid]['qty'] += (float)$qty;
}

function cart_totals($cart, $discount_percent=0) {
  $subtotal = 0; $tax_total = 0;
  foreach ($cart as $item) {
    $line = $item['price'] * $item['qty'];
    $subtotal += $line;
    $tax_total += $line * ($item['tax']/ (100 + $item['tax'])); // aus Brutto extrahieren
  }
  $discount = $subtotal * ($discount_percent/100);
  $total = $subtotal - $discount;
  // Steuer nach Rabatt neu berechnen proportional
  $tax_total = $tax_total * (1 - $discount_percent/100);
  return [$subtotal, $tax_total, $total];
}

function next_doc_no($pdo) {
  $year = (int)date('Y');
  $pdo->beginTransaction();
  $stmt = $pdo->prepare("SELECT id,last_no FROM sequences WHERE year=? FOR UPDATE");
  $stmt->execute([$year]);
  $row = $stmt->fetch();
  if (!$row) {
    $pdo->prepare("INSERT INTO sequences(year,last_no) VALUES(?,0)")->execute([$year]);
    $id = $pdo->lastInsertId();
    $row = ['id'=>$id,'last_no'=>0];
  }
  $next = $row['last_no'] + 1;
  $pdo->prepare("UPDATE sequences SET last_no=? WHERE year=?")->execute([$next,$year]);
  $pdo->commit();
  return sprintf('%d-%06d',$year,$next);
}

// Handle Actions
$action = $_POST['action'] ?? '';
$message = '';

if ($action === 'search') {
  $query = trim($_POST['query'] ?? '');
  $results = $query ? find_products($pdo, $query) : [];
}

if ($action === 'add') {
  $pid = (int)$_POST['product_id'];
  $qty = (float)($_POST['qty'] ?? 1);
  $stmt = $pdo->prepare("SELECT * FROM products WHERE id=?");
  $stmt->execute([$pid]);
  if ($row = $stmt->fetch()) {
    add_to_cart($cart, $row, $qty);
  }
}

if ($action === 'remove') {
  $pid = (int)$_POST['product_id'];
  unset($cart[$pid]);
}

if ($action === 'clear') {
  $cart = [];
}

if ($action === 'checkout' && !empty($cart)) {
  $doc_type = $_POST['doc_type'] === 'LS' ? 'LS' : 'BON';
  $payment = $_POST['payment_method'] ?? 'Bar';
  $discount = (float)($_POST['discount'] ?? 0);
  $customer_id = null;

  if ($doc_type === 'LS') {
    // Kundensuche per Nummer oder Name
    $kq = trim($_POST['customer_query'] ?? '');
    if ($kq==='') {
      $message = 'Bitte Kundennummer/Name angeben.';
    } else {
      $stmt = $pdo->prepare("SELECT id FROM customers WHERE customer_no=? OR name LIKE ?");
      $stmt->execute([$kq, '%'.$kq.'%']);
      $c = $stmt->fetch();
      if ($c) $customer_id = (int)$c['id'];
      else $message = 'Kunde nicht gefunden.';
    }
  }

  if ($message==='') {
    [$subtotal,$tax_total,$total] = cart_totals($cart, $discount);
    $doc_no = next_doc_no($pdo);

    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO sales(doc_no,doc_type,payment_method,discount_percent,user_id,customer_id,subtotal_gross,tax_total,total_gross)
                   VALUES(?,?,?,?,?,?,?,?,?)")
        ->execute([
          $doc_no,$doc_type,$payment,$discount,current_user()['id'],$customer_id,
          round($subtotal,2), round($tax_total,2), round($total,2)
        ]);
    $sale_id = (int)$pdo->lastInsertId();

    foreach ($cart as $pid=>$item) {
      $line = $item['price'] * $item['qty'];
      $pdo->prepare("INSERT INTO sale_items(sale_id,product_id,qty,price_gross,tax_rate,line_total_gross)
                     VALUES(?,?,?,?,?,?)")
          ->execute([$sale_id,$pid,$item['qty'],$item['price'],$item['tax'],round($line,2)]);
      // Bestand reduzieren
      $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id=?")->execute([$item['qty'],$pid]);
    }
    $pdo->commit();

    // Warenkorb leeren und zu PDF
    $_SESSION['cart'] = [];
    header('Location: sale_pdf.php?id='.$sale_id);
    exit;
  }
}
?>
<!doctype html>
<html lang="de">
<head>
  <meta charset="utf-8">
  <title>Hofladen POS</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <div class="brand">Bauernglück Hofladen</div>
  <nav class="paytabs">
    <form method="post" class="inline">
      <input type="hidden" name="action" value="checkout">
      <input type="hidden" name="doc_type" value="BON">
      <input type="hidden" name="discount" value="<?=htmlspecialchars($_POST['discount'] ?? '0')?>">
      <input type="hidden" name="payment_method" value="Bar">
      <button class="tab">Bar</button>
    </form>
    <form method="post" class="inline">
      <input type="hidden" name="action" value="checkout">
      <input type="hidden" name="doc_type" value="BON">
      <input type="hidden" name="discount" value="<?=htmlspecialchars($_POST['discount'] ?? '0')?>">
      <input type="hidden" name="payment_method" value="EC">
      <button class="tab">EC-Card</button>
    </form>
    <form method="post" class="inline">
      <input type="hidden" name="action" value="checkout">
      <input type="hidden" name="doc_type" value="BON">
      <input type="hidden" name="discount" value="<?=htmlspecialchars($_POST['discount'] ?? '0')?>">
      <input type="hidden" name="payment_method" value="Kreditkarte">
      <button class="tab">Credit-Card</button>
    </form>
  </nav>
  <div class="user">
    Angemeldet: <?=htmlspecialchars(current_user()['full_name'])?> |
    <a href="logout.php">Logout</a>
  </div>
</header>

<main class="grid">
  <section class="left">
    <form method="post" class="search">
      <input type="hidden" name="action" value="search">
      <input name="query" placeholder="Artikelnummer, Bezeichnung, Kategorie" value="<?=htmlspecialchars($_POST['query'] ?? '')?>">
      <button>Suche</button>
    </form>

    <?php if(!empty($results)): ?>
      <div class="results">
        <?php foreach ($results as $r): ?>
          <form method="post" class="result-row">
            <div>
              <strong><?=htmlspecialchars($r['name'])?></strong>
              <span class="muted">(<?=htmlspecialchars($r['sku'])?>, <?=htmlspecialchars($r['category'] ?? '–')?>, Bestand: <?=$r['stock']?> <?=$r['unit']?>)</span>
            </div>
            <div><?=number_format($r['price_gross'],2,',','.')?> €</div>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?=$r['id']?>">
            <input type="number" step="0.001" min="0.001" name="qty" value="1" class="qty">
            <button>Hinzufügen</button>
          </form>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="right">
    <h2>Bestellung</h2>
    <?php if($message): ?><div class="error"><?=$message?></div><?php endif; ?>
    <table class="cart">
      <thead><tr><th>Ware</th><th>Menge</th><th>Preis</th><th>Betrag</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($cart as $pid=>$item): ?>
        <tr>
          <td><?=htmlspecialchars($item['name'])?></td>
          <td><?=number_format($item['qty'],3,',','.')?> <?=$item['unit']?></td>
          <td><?=number_format($item['price'],2,',','.')?> €</td>
          <td><?=number_format($item['qty']*$item['price'],2,',','.')?> €</td>
          <td>
            <form method="post" class="inline">
              <input type="hidden" name="action" value="remove">
              <input type="hidden" name="product_id" value="<?=$pid?>">
              <button class="link">X</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <form method="post" class="checkout">
      <div class="row">
        <label>Rabatt (%)</label>
        <input type="number" step="0.01" name="discount" value="<?=htmlspecialchars($_POST['discount'] ?? '0')?>">
      </div>
      <div class="row">
        <label>Dokument</label>
        <select name="doc_type">
          <option value="BON">Bon (Barverkauf)</option>
          <option value="LS">Lieferschein</option>
        </select>
      </div>
      <div class="row">
        <label>Zahlungsart</label>
        <select name="payment_method">
          <option>Bar</option>
          <option>EC</option>
          <option>Kreditkarte</option>
          <option>Rechnung</option>
        </select>
      </div>
      <div class="row" id="customerRow">
        <label>Kundennummer/Name (für Lieferschein)</label>
        <input type="text" name="customer_query" placeholder="z.B. 10001 oder Bäckerei">
      </div>

      <?php
        $discount = (float)($_POST['discount'] ?? 0);
        [$subtotal,$tax_total,$total] = cart_totals($cart, $discount);
      ?>
      <div class="totals">
        <div>Zwischensumme: <?=number_format($subtotal,2,',','.')?> €</div>
        <div>Steuer (enthalten): <?=number_format($tax_total,2,',','.')?> €</div>
        <div class="grand">Gesamt: <?=number_format($total,2,',','.')?> €</div>
      </div>

      <input type="hidden" name="action" value="checkout">
      <button class="primary" <?=empty($cart)?'disabled':''?>>Verkauf abschließen</button>
      <button name="action" value="clear" class="secondary">Warenkorb leeren</button>
    </form>
  </section>
</main>

<footer class="status">
  <div><?=date('d.m.Y | H:i')?> Uhr</div>
</footer>

<script>
// Optional: Zeige/Verberge Kundenfeld je nach Dokumenttyp
document.querySelector('select[name="doc_type"]').addEventListener('change', (e)=>{
  document.getElementById('customerRow').style.display = e.target.value==='LS' ? 'flex' : 'none';
});
</script>
</body>
</html>
