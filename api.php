<?php
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/app/db.php';

$action = $_GET['action'] ?? 'list';

function jsonOut(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = db();

    if ($action === 'list') {
        $q = trim((string)($_GET['q'] ?? ''));
        $meals = trim((string)($_GET['meals'] ?? ''));
        $starsMin = $_GET['stars_min'] ?? '';
        $starsMax = $_GET['stars_max'] ?? '';
        $fromGFilter = trim((string)($_GET['from_gregorian'] ?? ''));
        $toGFilter = trim((string)($_GET['to_gregorian'] ?? ''));
        $order = strtolower(trim((string)($_GET['order'] ?? 'asc')));
        $order = in_array($order, ['asc', 'desc'], true) ? $order : 'asc';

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
            $params[] = (float)$starsMin;
        }
        if ($starsMax !== '' && is_numeric($starsMax)) {
            $where[] = 'stars <= ?';
            $params[] = (float)$starsMax;
        }

        $sql = 'SELECT * FROM hotels';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        // default ASC to "reverse" previous order
        $sql .= ' ORDER BY id ' . strtoupper($order);

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $hotels = $stmt->fetchAll();
        $periodStmt = $pdo->prepare('SELECT * FROM periods WHERE hotel_id = ? ORDER BY from_gregorian, id');
        $priceStmt = $pdo->prepare('SELECT * FROM prices WHERE period_id = ? LIMIT 1');

        foreach ($hotels as &$hotel) {
            $periodStmt->execute([$hotel['id']]);
            $periods = $periodStmt->fetchAll();

            // Optional date filter on periods (overlap range)
            if ($fromGFilter !== '' || $toGFilter !== '') {
                $fromTs = $fromGFilter !== '' ? strtotime($fromGFilter) : null;
                $toTs = $toGFilter !== '' ? strtotime($toGFilter) : null;

                $periods = array_values(array_filter($periods, function ($p) use ($fromTs, $toTs) {
                    $pFrom = strtotime($p['from_gregorian']);
                    $pTo = strtotime($p['to_gregorian']);
                    if ($fromTs !== null && $pTo < $fromTs) return false;
                    if ($toTs !== null && $pFrom > $toTs) return false;
                    return true;
                }));
            }

            foreach ($periods as &$period) {
                $priceStmt->execute([$period['id']]);
                $period['price'] = $priceStmt->fetch() ?: ['dbl' => 0, 'trpl' => 0, 'quad' => 0];
            }
            $hotel['periods'] = $periods;
        }

        // If date filter was used, hide hotels without matching periods
        if ($fromGFilter !== '' || $toGFilter !== '') {
            $hotels = array_values(array_filter($hotels, fn($h) => count($h['periods']) > 0));
        }

        jsonOut(['ok' => true, 'data' => $hotels]);
    }

    if ($action === 'save_hotel') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $starsInput = trim((string)($_POST['stars'] ?? ''));
        if ($starsInput === '' || !is_numeric($starsInput)) {
            jsonOut(['ok' => false, 'message' => 'Stars must be a number between 0 and 5 (step 0.5).'], 422);
        }

        $starsRaw = (float)$starsInput;
        if ($starsRaw < 0 || $starsRaw > 5) {
            jsonOut(['ok' => false, 'message' => 'Stars must be between 0 and 5.'], 422);
        }

        // Accept only increments of 0.5 exactly (0, 0.5, 1.0, 1.5, ... 5.0)
        $twice = $starsRaw * 2;
        if (abs($twice - round($twice)) > 1e-9) {
            jsonOut(['ok' => false, 'message' => 'Stars must be in steps of 0.5 (e.g., 3.5).'], 422);
        }

        $stars = round($twice) / 2;
        $meals = trim($_POST['meals'] ?? 'FB');
        $logoPath = trim((string)($_POST['logo_path'] ?? ''));
        $logoPath = $logoPath === '' ? null : $logoPath;

        if ($name === '') {
            jsonOut(['ok' => false, 'message' => 'Hotel name is required'], 422);
        }

        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE hotels SET name = ?, stars = ?, meals = ?, logo_path = ? WHERE id = ?');
            $stmt->execute([$name, $stars, $meals, $logoPath, $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO hotels (name, stars, meals, logo_path) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $stars, $meals, $logoPath]);
        }

        jsonOut(['ok' => true]);
    }

    if ($action === 'delete_hotel') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM hotels WHERE id = ?');
        $stmt->execute([$id]);
        jsonOut(['ok' => true]);
    }

    if ($action === 'save_period') {
        $id = (int)($_POST['id'] ?? 0);
        $hotelId = (int)($_POST['hotel_id'] ?? 0);

        $fromG = $_POST['from_gregorian'] ?? '';
        $toG = $_POST['to_gregorian'] ?? '';
        $fromH = trim($_POST['from_hijri'] ?? '');
        $toH = trim($_POST['to_hijri'] ?? '');
        $dbl = (float)($_POST['dbl'] ?? 0);
        $trpl = (float)($_POST['trpl'] ?? 0);
        $quad = (float)($_POST['quad'] ?? 0);

        if ($hotelId < 1 || $fromG === '' || $toG === '') {
            jsonOut(['ok' => false, 'message' => 'Invalid period data'], 422);
        }

        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE periods SET from_gregorian = ?, to_gregorian = ?, from_hijri = ?, to_hijri = ? WHERE id = ?');
            $stmt->execute([$fromG, $toG, $fromH, $toH, $id]);
            $priceStmt = $pdo->prepare('UPDATE prices SET dbl = ?, trpl = ?, quad = ? WHERE period_id = ?');
            $priceStmt->execute([$dbl, $trpl, $quad, $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO periods (hotel_id, from_gregorian, to_gregorian, from_hijri, to_hijri) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$hotelId, $fromG, $toG, $fromH, $toH]);
            $periodId = (int)$pdo->lastInsertId();
            $priceStmt = $pdo->prepare('INSERT INTO prices (period_id, dbl, trpl, quad) VALUES (?, ?, ?, ?)');
            $priceStmt->execute([$periodId, $dbl, $trpl, $quad]);
        }

        jsonOut(['ok' => true]);
    }

    if ($action === 'delete_period') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM periods WHERE id = ?');
        $stmt->execute([$id]);
        jsonOut(['ok' => true]);
    }

    jsonOut(['ok' => false, 'message' => 'Unknown action'], 404);
} catch (Throwable $e) {
    jsonOut(['ok' => false, 'message' => $e->getMessage()], 500);
}
