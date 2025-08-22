<?php
require __DIR__.'/../lib/db.php';
require __DIR__.'/../lib/auth.php';
require __DIR__.'/../lib/db.php';
require __DIR__.'/../lib/db.php';

echo '<pre>';
echo 'PHP DSN check'.PHP_EOL;
echo '- DATABASE()      = '.($pdo->query('SELECT DATABASE()')->fetchColumn() ?: '(none)').PHP_EOL;
echo '- USER()          = '.$pdo->query('SELECT USER()')->fetchColumn().PHP_EOL;
echo '- VERSION()       = '.$pdo->query('SELECT VERSION()')->fetchColumn().PHP_EOL;
echo '- CONNECTION      = '.$pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS).PHP_EOL;

$rows = $pdo->query("
  SELECT table_schema, table_name
  FROM information_schema.tables
  WHERE table_name IN ('users','Users','user','tbl_users')
  ORDER BY table_schema, table_name
")->fetchAll(PDO::FETCH_ASSOC);
echo '- FOUND TABLES    = '; print_r($rows);

echo '</pre>';

echo '<pre>';
echo 'DB: '.$pdo->query('SELECT DATABASE()')->fetchColumn().PHP_EOL;
echo 'Host: '.($pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS) ?? 'n/a').PHP_EOL;
print_r($pdo->query("SELECT TABLE_NAME FROM information_schema.tables WHERE table_schema=DATABASE() AND TABLE_NAME IN ('users','tbl_users')")->fetchAll(PDO::FETCH_COLUMN));
echo '</pre>';


$error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $ok = login($pdo, $_POST['username'] ?? '', $_POST['password'] ?? '');
  if ($ok) { header('Location: dashboard.php'); exit; }
  $error = 'Anmeldung fehlgeschlagen';
}
?>
<!doctype html>
<html lang="de">
<head>
  <meta charset="utf-8">
  <title>Hofladen POS - Login</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login">
  <div class="login-box">
    <h1>Bauernglück Hofladen</h1>
    <?php if ($error): ?><div class="error"><?=htmlspecialchars($error)?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <label>UserID</label>
      <input type="text" name="username" required autofocus>
      <label>Passwort</label>
      <input type="password" name="password" required>
      <button type="submit">Anmelden</button>
    </form>
  </div>
</body>
</html>
