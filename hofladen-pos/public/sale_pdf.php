<?php
require __DIR__.'/../lib/db.php';
require __DIR__.'/../lib/auth.php';
require_login();
require __DIR__.'/../lib/fpdf.php';

function enc($s) {
    return mb_convert_encoding($s ?? '', 'ISO-8859-1', 'UTF-8');
}

$sale_id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT s.*, u.full_name, c.customer_no, c.name AS customer_name, c.street, c.zip, c.city
                       FROM sales s
                       JOIN users u ON u.id=s.user_id
                       LEFT JOIN customers c ON c.id=s.customer_id
                       WHERE s.id=?");
$stmt->execute([$sale_id]);
$sale = $stmt->fetch();
if (!$sale) { exit('Beleg nicht gefunden'); }

$items = $pdo->prepare("SELECT si.*, p.name, p.unit FROM sale_items si JOIN products p ON p.id=si.product_id WHERE sale_id=?");
$items->execute([$sale_id]);
$rows = $items->fetchAll();

// Unternehmerdaten (anpassen)
$merchant = [
  'name' => enc('Bauernglück Hofladen'),
  'street' => 'Hofweg 7',
  'zipcity' => '42285 Wuppertal',
  'taxid' => 'DE123456789' // optional
];

$pdf = new FPDF('P','mm','A4');
$pdf->AddPage();
$pdf->SetFont('Arial','B',14);
$pdf->Cell(0,8,$merchant['name'],0,1);
$pdf->SetFont('Arial','',10);
$pdf->Cell(0,5,$merchant['street'],0,1);
$pdf->Cell(0,5,$merchant['zipcity'],0,1);
if (!empty($merchant['taxid'])) $pdf->Cell(0,5,'USt-IdNr.: '.$merchant['taxid'],0,1);
$pdf->Ln(4);

$pdf->SetFont('Arial','B',12);
$title = $sale['doc_type']==='LS' ? 'Lieferschein' : 'Kassenbon';
$pdf->Cell(0,7,$title.' '.$sale['doc_no'],0,1);
$pdf->SetFont('Arial','',10);
$pdf->Cell(0,6,'Datum: '.date('d.m.Y H:i', strtotime($sale['created_at'])).'   Kassierer: '.$sale['full_name'].'   Zahlungsart: '.$sale['payment_method'],0,1);

if ($sale['doc_type']==='LS') {
  $pdf->Cell(0,6,'Kunde: '.($sale['customer_no'] ? $sale['customer_no'].' - ' : '').($sale['customer_name'] ?? ''),0,1);
  if ($sale['street']) $pdf->Cell(0,6,$sale['street'].', '.$sale['zip'].' '.$sale['city'],0,1);
}
$pdf->Ln(2);

// Tabelle
$pdf->SetFont('Arial','B',10);
$pdf->Cell(90,7,'Artikel',1);
$pdf->Cell(20,7,'Menge',1,0,'R');
$pdf->Cell(30,7,'Preis (Brutto)',1,0,'R');
$pdf->Cell(30,7,'Betrag',1,1,'R');
$pdf->SetFont('Arial','',10);

foreach ($rows as $r) {
  $pdf->Cell(90,7,mb_convert_encoding($r['name'],'ISO-8859-1','UTF-8'),1);
  $pdf->Cell(20,7,number_format($r['qty'],3,',','.').' '.$r['unit'],1,0,'R');
  $pdf->Cell(30,7,number_format($r['price_gross'],2,',','.').' Euro',1,0,'R');
  $pdf->Cell(30,7,number_format($r['line_total_gross'],2,',','.').' Euro',1,1,'R');
}

// Summen
$pdf->Ln(2);
$pdf->Cell(0,6,'Rabatt: '.number_format($sale['discount_percent'],2,',','.').'%','',1,'R');
$pdf->Cell(0,6,'Enth. Steuer: '.number_format($sale['tax_total'],2,',','.').' Euro','',1,'R');
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,8,'Gesamt (Brutto): '.number_format($sale['total_gross'],2,',','.').' Euro',0,1,'R');

$pdf->SetFont('Arial','',9);
$pdf->Ln(4);
$pdf->MultiCell(0,5,"Hinweis gem. §33 UStDV: Dieser Beleg enthaelt eine fortlaufende Nummer (".$sale['doc_no']."), Datum der Ausstellung, Menge und Art der gelieferten Gegenstaende sowie Entgelt und darauf entfallenden Steuerbetrag mit Steuersatz. Aufbewahren!");

// Ausgabe
$pdf->Output('I', ($title.'-'.$sale['doc_no'].'.pdf'));
