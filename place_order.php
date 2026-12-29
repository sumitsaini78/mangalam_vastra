<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');

$dbFile = __DIR__ . '/admin/db.php';
if (!is_file($dbFile)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'DB config missing.']);
    exit;
}
require_once $dbFile;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload.']);
    exit;
}

$token = (string) ($data['csrf_token'] ?? '');
$sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $token)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Security check (CSRF) failed. Page refresh karein.']);
    exit;
}

$name  = trim((string) ($data['name'] ?? ''));
$phone = preg_replace('/\D+/', '', trim((string) ($data['phone'] ?? '')));
$city  = trim((string) ($data['city'] ?? ''));
$items = $data['items'] ?? [];

if ($name === '' || strlen($phone) < 10 || $city === '' || !is_array($items) || count($items) === 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Kripya valid naam, phone, city aur cart items bhejein.']);
    exit;
}

$summaryParts = [];
$amount = 0.0;
foreach ($items as $item) {
    if (!is_array($item)) {
        continue;
    }
    $iName = trim((string) ($item['name'] ?? 'Item'));
    $size  = trim((string) ($item['size'] ?? 'M'));
    $qty   = max(1, (int) ($item['qty'] ?? 1));
    $price = max(0.0, (float) ($item['price'] ?? 0));
    $amount += $price * $qty;
    $summaryParts[] = "{$iName} ({$size} x{$qty})";
}

if (!$summaryParts || $amount <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Invalid cart total.']);
    exit;
}

$delivery = $amount >= 999 ? 0.0 : 79.0;
$finalAmount = $amount + $delivery;
$orderCode = 'ORD-' . strtoupper(bin2hex(random_bytes(3)));

try {
    $pdo->beginTransaction();

    // Upsert user by phone
    $findUser = $pdo->prepare('SELECT id FROM users WHERE phone = :phone LIMIT 1');
    $findUser->execute([':phone' => $phone]);
    $userId = $findUser->fetchColumn();

    if ($userId) {
        $userId = (int) $userId;
        $updUser = $pdo->prepare('UPDATE users SET name = :name, city = :city WHERE id = :id');
        $updUser->execute([':name' => $name, ':city' => $city, ':id' => $userId]);
    } else {
        $insUser = $pdo->prepare('INSERT INTO users (name, phone, city) VALUES (:name, :phone, :city)');
        $insUser->execute([':name' => $name, ':phone' => $phone, ':city' => $city]);
        $userId = (int) $pdo->lastInsertId();
    }

    $insOrder = $pdo->prepare(
        'INSERT INTO orders (order_code, user_id, customer_name, item_summary, amount, status)
         VALUES (:code, :uid, :cname, :summary, :amount, :status)'
    );
    $insOrder->execute([
        ':code'    => $orderCode,
        ':uid'     => $userId,
        ':cname'   => $name,
        ':summary' => mb_substr(implode(', ', $summaryParts), 0, 500),
        ':amount'  => $finalAmount,
        ':status'  => 'Pending',
    ]);

    $pdo->commit();
    echo json_encode(['ok' => true, 'order_code' => $orderCode, 'total' => $finalAmount]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Order save nahi ho saka.']);
}