<?php
declare(strict_types=1);

session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?tab=products');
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
    header('Location: ../index.php?tab=products&msg=error');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    header('Location: ../index.php?tab=products&msg=error');
    exit;
}

try {
    $sel = $pdo->prepare('SELECT image_path FROM products WHERE id = :id LIMIT 1');
    $sel->execute([':id' => $id]);
    $row = $sel->fetch();

    if (!$row) {
        header('Location: ../index.php?tab=products&msg=error');
        exit;
    }

    $del = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $del->execute([':id' => $id]);

    if ($del->rowCount() !== 1) {
        header('Location: ../index.php?tab=products&msg=error');
        exit;
    }

    $imagePath = (string) ($row['image_path'] ?? '');
    if (
        $imagePath !== '' &&
        $imagePath !== 'uploads/products/default.png' &&
        str_starts_with($imagePath, 'uploads/products/')
    ) {
        $fullPath = realpath(__DIR__ . '/../../' . $imagePath);
        $rootDir  = realpath(__DIR__ . '/../../uploads/products');
        if ($fullPath && $rootDir && str_starts_with($fullPath, $rootDir . DIRECTORY_SEPARATOR) && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    header('Location: ../index.php?tab=products&msg=deleted');
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    header('Location: ../index.php?tab=products&msg=error');
    exit;
}
