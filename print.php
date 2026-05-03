<?php
require __DIR__ . '/app/db.php';
$hotelId = (int)($_GET['hotel_id'] ?? 0);
if ($hotelId < 1) {
    http_response_code(404);
    exit('Hotel not found');
}
$pdo = db();
$hStmt = $pdo->prepare('SELECT * FROM hotels WHERE id = ?');
$hStmt->execute([$hotelId]);
$hotel = $hStmt->fetch();
if (!$hotel) {
    http_response_code(404);
    exit('Hotel not found');
}
$pStmt = $pdo->prepare('SELECT p.*, pr.dbl, pr.trpl, pr.quad FROM periods p LEFT JOIN prices pr ON pr.period_id = p.id WHERE p.hotel_id = ? ORDER BY p.from_gregorian, p.id');
$pStmt->execute([$hotelId]);
$periods = $pStmt->fetchAll();

?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Print <?= htmlspecialchars($hotel['name']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Teko:wght@400;500;600;700&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
html,body{margin:0;padding:0}
body{margin:0;font-family:'Cairo',sans-serif;color:#1f2328}
.print-root, .page { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.page{width:210mm;min-height:297mm;page-break-after:always;background:#fff;position:relative;padding:30mm 10mm 28mm}
.page:last-child{page-break-after:auto}
.page.full-bleed{padding:0}
.full-img{width:210mm;height:297mm;object-fit:cover;display:block}
.hotel-card{border:1px solid #ddd;border-radius:12px;overflow:hidden;background:#fff;box-shadow:0 4px 12px rgba(0,0,0,.04)}
.hotel-head{padding:12px 16px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #eee;gap:12px}
.hotel-meta{display:flex;align-items:center;gap:14px}
.hotel-logo{height:14mm;display:flex;align-items:center;justify-content:center}
.hotel-logo img{max-height:14mm;width:auto;display:block}
.hotel-title{font-size:22px;font-weight:800;line-height:1.1}
.sub{font-size:12px;color:#666;font-weight:700}
.period-table th{background:#272b30;color:#fff;border:1px solid #3e434a;padding:10px 6px;font-weight:800;font-size:12px}
.period-table td{border:1px solid #e6e6e6;text-align:center;padding:10px 6px;font-size:14px}
.period-table{width:100%;border-collapse:collapse;background:#fff}
.hijri{display:block;color:#d48400;font-size:11px;font-weight:800}
.header{position:absolute;left:0;right:0;top:0;height:17mm;padding:0 8mm;display:flex;justify-content:space-between;align-items:center;background:linear-gradient(90deg,#cfb15a,#ad8f3b,#8c742e);border-bottom:1px solid #8a6f29;font-weight:800}
.footer{position:absolute;left:0;right:0;bottom:0;height:17mm;padding:0 8mm;display:flex;justify-content:space-between;align-items:center;background:linear-gradient(90deg,#cfb15a,#ad8f3b,#8c742e);border-top:1px solid #8a6f29;color:#fffef7;font-size:4mm;font-weight:700}
.title{margin:0 auto 8px;width:max-content;padding:3px 18px;border-radius:8px;background:#ad8f3b;color:#111;font-size:16mm;line-height:1}
.hotel-name{text-align:center;font-size:14mm;line-height:1;margin:2mm 0}
.star{display:flex;align-items:center;justify-content:center;gap:3mm;line-height:1;margin:0}
.star-rating{--max:5;--rating:0;position:relative;display:inline-block;font-size:10mm;line-height:1}
.star-rating::before{content:"★★★★★";color:#d6d6d6}
.star-rating::after{content:"★★★★★";color:#f6c513;position:absolute;inset:0 auto 0 0;width:calc((var(--rating)/var(--max))*100%);overflow:hidden;white-space:nowrap}
.star-value{font-size:5mm;font-weight:700;color:#666}
table{width:100%;border-collapse:collapse;background:#fff}
th,td{border:1px solid #ad8f3b;text-align:center;padding:2mm}
th{background:linear-gradient(#363b42,#252a30);color:#fff;font-size:7mm;font-weight:500}
td{font-size:8mm}
.hijri{display:block;color:#d48400;font-size:5mm;font-weight:800}
.section-title{font-size:14mm;text-align:center;margin:4mm 0}
.bank-wrap{border:1px solid #f39c12;border-radius:8px;overflow:hidden;margin-bottom:8mm}
.bank-row{display:flex}.bank-row div{padding:2mm 3mm;border-top:1px solid #222;font-size:7mm}
.bank-row .k{width:40%;background:#2f3237;color:#e9c86d;border-right:1px solid #222}
.bank-row .v{width:60%;background:#fff}
.team-table td{font-size:6mm}
@media print{
  @page{size:A4;margin:0}
  *{ -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
</head>
<body class="print-root">
  <!-- ثابت: صفحة الغلاف (أول صفحة دائمًا) -->
  <section class="page full-bleed">
    <img class="full-img" src="assets/img/print-cover.png" alt="Cover">
  </section>

  <!-- وسط: بيانات الفندق (ستايل الموقع) -->
  <section class="page">
    <div class="header"><span>FOR HAJJ &amp; UMRAH SERVICES</span><span>Konoz United</span></div>
    <div class="footer"><span>+966 566641065</span><span>www.konozunited.net</span><span>KonozUnitedOfficial</span><span>info@konozunited.com</span></div>

    <div class="hotel-card">
      <div class="hotel-head">
        <div class="hotel-meta">
          <?php
            $logo = $hotel['logo_path'] ?? null;
            if (is_string($logo) && $logo !== '') {
                $normalized = preg_replace('#^(\./)#', '', $logo);
                if (strpos($normalized, 'assets/img/') === 0 || strpos($normalized, 'assets/img\\') === 0) {
                    echo '<div class="hotel-logo"><img src="' . htmlspecialchars($normalized) . '" alt=""></div>';
                }
            }
          ?>
          <div>
            <div class="hotel-title"><?= htmlspecialchars($hotel['name']) ?></div>
            <div class="sub">Meals: <?= htmlspecialchars($hotel['meals']) ?></div>
          </div>
        </div>
        <div class="star">
          <span class="star-rating" style="--rating:<?= (float)$hotel['stars'] ?>"></span>
          <span class="star-value"><?= number_format((float)$hotel['stars'], 1) ?></span>
        </div>
      </div>
      <table class="period-table">
        <thead>
          <tr><th colspan="2">Period</th><th colspan="3">Room Type</th></tr>
          <tr><th>From</th><th>To</th><th>DBL</th><th>TRPL</th><th>QUAD</th></tr>
        </thead>
        <tbody>
        <?php foreach ($periods as $p): ?>
          <tr>
            <td><?= date('j/n/Y', strtotime($p['from_gregorian'])) ?><span class="hijri"><?= htmlspecialchars($p['from_hijri']) ?></span></td>
            <td><?= date('j/n/Y', strtotime($p['to_gregorian'])) ?><span class="hijri"><?= htmlspecialchars($p['to_hijri']) ?></span></td>
            <td><?= (int)$p['dbl'] ?></td>
            <td><?= (int)$p['trpl'] ?></td>
            <td><?= (int)$p['quad'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- قبل الأخيرة: صفحة البنوك كصورة ثابتة -->
  <section class="page full-bleed">
    <img class="full-img" src="assets/img/print-bank-accounts.png" alt="Bank Accounts">
  </section>

<script>window.print();</script>
</body>
</html>
