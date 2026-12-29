<?php
declare(strict_types=1);

session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?tab=orders');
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
    header('Location: ../index.php?tab=orders&msg=error');
    exit;
}

$id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? '';

$allowed = ['Accepted', 'Rejected'];

if (!$id || $id < 1 || !in_array($status, $allowed, true)) {
    header('Location: ../index.php?tab=orders&msg=error');
    exit;
}

try {
    $stmt = $pdo->prepare(
        "UPDATE orders
         SET status = :status
         WHERE id = :id
           AND status = 'Pending'"
    );
    $stmt->execute([
        ':status' => $status,
        ':id'     => $id,
    ]);

    if ($stmt->rowCount() !== 1) {
        header('Location: ../index.php?tab=orders&msg=error');
        exit;
    }

    header('Location: ../index.php?tab=orders&msg=order');
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    header('Location: ../index.php?tab=orders&msg=error');
    exit;
}
