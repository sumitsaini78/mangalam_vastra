<?php
declare(strict_types=1);

session_start();

$dbFile = __DIR__ . '/admin/db.php';
if (!is_file($dbFile)) {
    http_response_code(500);
    exit('DB config missing.');
}
require_once $dbFile;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$sessionToken = $_SESSION['csrf_token'] ?? '';
$postedToken  = $_POST['csrf_token'] ?? '';
if (
    !is_string($sessionToken) ||
    $sessionToken === '' ||
    !is_string($postedToken) ||
    !hash_equals($sessionToken, $postedToken)
) {
    header('Location: index.php?query_status=error');
    exit;
}

$name    = trim((string) ($_POST['name'] ?? ''));
$phone   = preg_replace('/[^\d+]/', '', trim((string) ($_POST['phone'] ?? '')));
$message = trim((string) ($_POST['message'] ?? ''));

if (
    $name === '' || mb_strlen($name) > 120 ||
    strlen($phone) < 10 || strlen($phone) > 20 ||
    $message === '' || mb_strlen($message) > 2000
) {
    header('Location: index.php?query_status=invalid');
    exit;
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO queries (name, phone, message, status)
         VALUES (:name, :phone, :message, :status)'
    );
    $stmt->execute([
        ':name'    => $name,
        ':phone'   => $phone,
        ':message' => $message,
        ':status'  => 'Open',
    ]);

    header('Location: index.php?query_status=sent');
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    header('Location: index.php?query_status=error');
    exit;
}