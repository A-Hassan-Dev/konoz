<?php
require __DIR__ . '/app/db.php';

$q = trim((string) ($_GET['q'] ?? ''));
$meals = trim((string) ($_GET['meals'] ?? ''));
$starsMin = $_GET['stars_min'] ?? '';
$starsMax = $_GET['stars_max'] ?? '';
$fromGFilter = trim((string) ($_GET['from_gregorian'] ?? ''));
$toGFilter = trim((string) ($_GET['to_gregorian'] ?? ''));
$order = strtolower(trim((string) ($_GET['order'] ?? 'asc')));
$order = in_array($order, ['asc', 'desc'], true) ? $order : 'asc';

$pdo = db();

$where = [];
$params = [];
if ($q !== '') {
  $where[] = 'name LIKE ?';
  $params[] = '%' . $q . '%';
}
if ($meals !== '') {
  $where[] = 'meals = ?';
  $params[] = $meals;
}
if ($starsMin !== '' && is_numeric($starsMin)) {
  $where[] = 'stars >= ?';
  $params[] = (float) $starsMin;
}
if ($starsMax !== '' && is_numeric($starsMax)) {
  $where[] = 'stars <= ?';
  $params[] = (float) $starsMax;
}

$sql = 'SELECT * FROM hotels';
if ($where) {
  $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY id ' . strtoupper($order);

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$hotels = $stmt->fetchAll();

$periodStmt = $pdo->prepare('SELECT * FROM periods WHERE hotel_id = ? ORDER BY from_gregorian, id');
$priceStmt = $pdo->prepare('SELECT * FROM prices WHERE period_id = ? LIMIT 1');

foreach ($hotels as &$hotel) {
  $periodStmt->execute([$hotel['id']]);
  $periods = $periodStmt->fetchAll();

  if ($fromGFilter !== '' || $toGFilter !== '') {
    $fromTs = $fromGFilter !== '' ? strtotime($fromGFilter) : null;
    $toTs = $toGFilter !== '' ? strtotime($toGFilter) : null;

    $periods = array_values(array_filter($periods, function ($p) use ($fromTs, $toTs) {
      $pFrom = strtotime($p['from_gregorian']);
      $pTo = strtotime($p['to_gregorian']);
      if ($fromTs !== null && $pTo < $fromTs) {
        return false;
      }
      if ($toTs !== null && $pFrom > $toTs) {
        return false;
      }
      return true;
    }));
  }

  foreach ($periods as &$period) {
    $priceStmt->execute([$period['id']]);
    $price = $priceStmt->fetch() ?: ['dbl' => 0, 'trpl' => 0, 'quad' => 0];
    $period['price'] = $price;

    // Flatten for print templates (avoid undefined index warnings)
    $period['dbl'] = (float) ($price['dbl'] ?? 0);
    $period['trpl'] = (float) ($price['trpl'] ?? 0);
    $period['quad'] = (float) ($price['quad'] ?? 0);
  }
  unset($period);
  $hotel['periods'] = $periods;
}

if ($fromGFilter !== '' || $toGFilter !== '') {
  $hotels = array_values(array_filter($hotels, fn($h) => count($h['periods']) > 0));
}
unset($hotel);

$hotelPages = array_chunk(array_values($hotels), 5);

?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Print All Hotels</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
  <style>
    * {
      box-sizing: border-box
    }

    html,
    body {
      margin: 0;
      padding: 0
    }

    body {
      font-family: 'Cairo', sans-serif;
      color: #1f2328;
      background: #fff
    }

    .print-root {
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact
    }

    .page {
      width: 210mm;
      min-height: 297mm;
      page-break-after: always;
      background: #fff;
      position: relative
    }

    .page:last-child {
      page-break-after: auto
    }

    .page.full-bleed {
      padding: 0
    }

    .full-img {
      width: 210mm;
      height: 297mm;
      object-fit: cover;
      display: block;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact
    }

    .page.page-sheet {
      display: flex !important;
      flex-direction: column;
      padding: 0 !important;
      overflow: hidden
    }

    .page.page-sheet .header,
    .page.page-sheet .footer {
      position: relative !important;
      left: auto;
      right: auto;
      top: auto;
      bottom: auto;
      flex: 0 0 17mm;
      height: 17mm;
      min-height: 17mm;
      width: 100%
    }

    .page.page-sheet .page-body {
      flex: 1 1 auto;
      min-height: 0;
      display: flex;
      flex-direction: column;
      gap: 10px;
      padding: 6mm 10mm 8mm;
      width: 100%;
    }

    .page-five-pack.page-sheet .page-body {
      padding: 5mm 9mm 6mm
    }

    .header {
      padding: 0 8mm;
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: linear-gradient(90deg, #cfb15a, #ad8f3b, #8c742e);
      border-bottom: 1px solid #8a6f29;
      font-weight: 800;
      color: #111
    }

    .footer {
      padding: 0 8mm;
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: linear-gradient(90deg, #cfb15a, #ad8f3b, #8c742e);
      border-top: 1px solid #8a6f29;
      color: #fffef7;
      font-size: 4mm;
      font-weight: 700
    }

    .page,
    .hotel-card {
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact
    }

    .page-body {
      display: flex;
      flex-direction: column;
      gap: 10px
    }

    .page-body-dense {
      gap: 7px
    }

    .page-body-dense .hotel-head {
      padding: 9px 14px
    }

    .page-body-dense .hotel-title {
      font-size: 18px
    }

    .page-body-dense .hotel-logo {
      height: 11.5mm
    }

    .page-body-dense .hotel-logo img {
      max-height: 11.5mm
    }

    .page-body-dense .period-table th,
    .page-body-dense .period-table td {
      padding: 7px 5px;
      font-size: 13px;
      font-weight: 700
    }

    .page-body-dense .hijri {
      font-size: 11px
    }

    .page-body-dense .star-rating {
      font-size: 8.5mm
    }

    .page-body-dense .star-value {
      font-size: 4.2mm
    }

    .page-body-xdense {
      gap: 5px;
      padding-top: 1mm
    }

    .page-body-xdense .hotel-head {
      padding: 7px 11px;
      gap: 9px
    }

    .page-body-xdense .hotel-title {
      font-size: 16px
    }

    .page-body-xdense .sub {
      font-size: 11px;
      margin-top: 2px
    }

    .page-body-xdense .hotel-logo {
      height: 9.5mm
    }

    .page-body-xdense .hotel-logo img {
      max-height: 9.5mm
    }

    .page-body-xdense .period-table th {
      font-size: 11px;
      padding: 6px 4px
    }

    .page-body-xdense .period-table td {
      padding: 5px 4px;
      font-size: 12px
    }

    .page-body-xdense .hijri {
      font-size: 9.5px;
      line-height: 1.2
    }

    .page-body-xdense .star-rating {
      font-size: 7.25mm
    }

    .page-body-xdense .star-value {
      font-size: 3.75mm
    }

    .page-body-hotel-sep {
      gap: 12px;
      padding-top: 1mm
    }

    .page-body-hotel-sep>.hotel-card:not(:last-child) {
      padding-bottom: 10px;
      margin-bottom: 2px;
      border-bottom: 1px solid rgba(172, 143, 59, .42);
    }

    .page-body-five-fill {
      gap: 8px !important
    }

    .page-body-five-fill.page-body-hotel-sep {
      gap: 8px !important
    }

    .page-body-five-fill.page-body-hotel-sep>.hotel-card:not(:last-child) {
      margin-bottom: 0;
      padding-bottom: 8px;
      border-bottom: 1px solid rgba(148, 126, 74, .42);
    }

    .page-body-five-fill .hotel-head {
      padding: 9px 14px;
      gap: 11px;
      border-bottom-color: #e4e4e4
    }

    .page-body-five-fill .hotel-meta {
      align-items: flex-start
    }

    .page-body-five-fill .hotel-title {
      font-size: 16px;
      line-height: 1.15;
      font-weight: 800
    }

    .page-body-five-fill .sub {
      font-size: 11px;
      margin-top: 3px
    }

    .page-body-five-fill .hotel-logo {
      height: 11mm
    }

    .page-body-five-fill .hotel-logo img {
      max-height: 11mm;
      width: auto;
      display: block
    }

    .page-body-five-fill .period-table th,
    .page-body-five-fill .period-table td {
      padding: 6px 6px;
      font-size: 11px;
      font-weight: 700;
      line-height: 1.2;
    }

    .page-body-five-fill .period-table th {
      font-weight: 800;
      font-size: 10px;
      padding: 7px 5px
    }

    .page-body-five-fill .hijri {
      font-size: 8.5px;
      line-height: 1.2;
      margin-top: 2px;
      font-weight: 800
    }

    .page-body-five-fill .star {
      align-items: center;
      padding-top: 1px
    }

    .page-body-five-fill .star-rating {
      font-size: 7.5mm
    }

    .page-body-five-fill .star-value {
      font-size: 3.75mm;
      font-weight: 800;
      color: #444
    }

    .page-body-five-fill .hotel-card {
      border-radius: 11px;
      border-color: #cfd2d8;
      box-shadow: 0 2px 7px rgba(0, 0, 0, .06)
    }

    .hotel-card {
      border: 1px solid #ddd;
      border-radius: 12px;
      overflow: hidden;
      background: #fff;
      box-shadow: 0 4px 12px rgba(0, 0, 0, .04);
      break-inside: avoid;
      page-break-inside: avoid;
    }

    .hotel-head {
      padding: 13px 17px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 1px solid #eee;
      gap: 13px
    }

    .hotel-meta {
      display: flex;
      align-items: center;
      gap: 14px
    }

    .hotel-logo {
      height: 15mm;
      display: flex;
      align-items: center;
      justify-content: center
    }

    .hotel-logo img {
      max-height: 15mm;
      width: auto;
      display: block
    }

    .hotel-title {
      font-size: 23px;
      font-weight: 800;
      line-height: 1.1;
      margin: 0
    }

    .sub {
      font-size: 12px;
      color: #666;
      font-weight: 700;
      margin-top: 4px
    }

    .star {
      display: flex;
      align-items: center;
      gap: 4mm;
      line-height: 1
    }

    .star-rating {
      --max: 5;
      --rating: 0;
      position: relative;
      display: inline-block;
      font-size: 10mm;
      line-height: 1
    }

    .star-rating::before {
      content: "★★★★★";
      color: #d6d6d6
    }

    .star-rating::after {
      content: "★★★★★";
      color: #f6c513;
      position: absolute;
      inset: 0 auto 0 0;
      width: calc((var(--rating)/var(--max))*100%);
      overflow: hidden;
      white-space: nowrap
    }

    .star-value {
      font-size: 5mm;
      font-weight: 800;
      color: #666
    }

    .period-table th {
      background: #272b30;
      color: #fff;
      border: 1px solid #3e434a;
      padding: 11px 7px;
      font-weight: 800;
      font-size: 13px
    }

    .period-table td {
      border: 1px solid #e6e6e6;
      text-align: center;
      padding: 11px 7px;
      font-size: 15px;
      font-weight: 700
    }

    .period-table {
      width: 100%;
      border-collapse: collapse;
      background: #fff
    }

    .hijri {
      display: block;
      color: #d48400;
      font-size: 11px;
      font-weight: 800
    }

    @media print {
      @page {
        size: A4;
        margin: 0
      }

      * {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact
      }
    }
  </style>
</head>

<body class="print-root">
  <section class="page full-bleed">
    <img class="full-img" src="assets/img/print-cover.png" alt="Cover">
  </section>

  <?php foreach ($hotelPages as $group): ?>
    <?php
    $gCount = count($group);
    $pageSectionClass = $gCount === 5 ? ' page-five-pack' : '';
    $pageBodyMods = '';
    if ($gCount === 5) {
      $pageBodyMods = ' page-body-five-fill';
    } elseif ($gCount >= 4) {
      $pageBodyMods = ' page-body-dense page-body-xdense';
    } elseif ($gCount >= 3) {
      $pageBodyMods = ' page-body-dense';
    }
    if ($gCount > 1) {
      $pageBodyMods .= ' page-body-hotel-sep';
    }
    ?>
    <section class="page page-sheet<?= $pageSectionClass ?>">
      <header class="header"><span>FOR HAJJ &amp; UMRAH SERVICES</span><span>Konoz United</span></header>

      <div class="page-body<?= $pageBodyMods ?>">
        <?php foreach ($group as $hotel): ?>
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
                <span class="star-rating" style="--rating:<?= (float) $hotel['stars'] ?>"></span>
                <span class="star-value"><?= number_format((float) $hotel['stars'], 1) ?></span>
              </div>
            </div>

            <?php if (count($hotel['periods']) > 0): ?>
              <table class="period-table">
                <thead>
                  <tr>
                    <th colspan="2">Period</th>
                    <th colspan="3">Room Type</th>
                  </tr>
                  <tr>
                    <th>From</th>
                    <th>To</th>
                    <th>DBL</th>
                    <th>TRPL</th>
                    <th>QUAD</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($hotel['periods'] as $p): ?>
                    <tr>
                      <td><?= date('j/n/Y', strtotime($p['from_gregorian'])) ?><span
                          class="hijri"><?= htmlspecialchars($p['from_hijri']) ?></span></td>
                      <td><?= date('j/n/Y', strtotime($p['to_gregorian'])) ?><span
                          class="hijri"><?= htmlspecialchars($p['to_hijri']) ?></span></td>
                      <td><?= (int) ($p['dbl'] ?? 0) ?></td>
                      <td><?= (int) ($p['trpl'] ?? 0) ?></td>
                      <td><?= (int) ($p['quad'] ?? 0) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>

      <footer class="footer"><span>+966
          566641065</span><span>www.konozunited.net</span><span>KonozUnitedOfficial</span><span>info@konozunited.com</span>
      </footer>
    </section>
  <?php endforeach; ?>

  <section class="page full-bleed">
    <img class="full-img" src="assets/img/print-bank-accounts.png" alt="Bank Accounts">
  </section>

  <script>window.print();</script>
</body>

</html>