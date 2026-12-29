<?php
declare(strict_types=1);

session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: ../login.php');
    exit;
}

$dbFile = __DIR__ . '/../db.php';
if (!is_file($dbFile)) {
    error_log('Missing DB file: ' . $dbFile);
    header('Location: ../index.php?tab=products&msg=error');
    exit;
}
require_once $dbFile;

if (!isset($pdo) || !($pdo instanceof PDO)) {
    error_log('PDO not initialized in admin/actions/add_product.php');
    header('Location: ../index.php?tab=products&msg=error');
    exit;
}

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

$name     = trim((string) ($_POST['name'] ?? ''));
$category = trim((string) ($_POST['category'] ?? ''));
$price    = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_INT);
$mrp      = filter_input(INPUT_POST, 'mrp', FILTER_VALIDATE_INT);
$stock    = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);

$allowedCategories = ['Coat Pant', 'Blazer', 'Kurta Pajama', 'Kurti', 'Suit Set'];

if (
    $name === '' ||
    mb_strlen($name) > 180 ||
    !in_array($category, $allowedCategories, true) ||
    !$price || $price < 1 ||
    !$mrp || $mrp < 1 ||
    $stock === false || $stock === null || $stock < 0
) {
    header('Location: ../index.php?tab=products&msg=error');
    exit;
}

$imagePath = 'uploads/products/default.png';
$movedFile = null;

if (
    isset($_FILES['product_image']) &&
    is_array($_FILES['product_image']) &&
    (int) ($_FILES['product_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
) {
    $uploadError = (int) ($_FILES['product_image']['error'] ?? UPLOAD_ERR_NO_FILE);
    $tmpPath     = (string) ($_FILES['product_image']['tmp_name'] ?? '');
    $fileSize    = (int) ($_FILES['product_image']['size'] ?? 0);

    if ($uploadError !== UPLOAD_ERR_OK || $tmpPath === '' || $fileSize <= 0 || $fileSize > 2 * 1024 * 1024) {
        header('Location: ../index.php?tab=products&msg=error');
        exit;
    }

    if (!is_uploaded_file($tmpPath)) {
        header('Location: ../index.php?tab=products&msg=error');
        exit;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmpPath);
    $extMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($extMap[$mime]) || getimagesize($tmpPath) === false) {
        header('Location: ../index.php?tab=products&msg=error');
        exit;
    }

    $uploadDir = __DIR__ . '/../../uploads/products';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        error_log('Failed to create upload dir: ' . $uploadDir);
        header('Location: ../index.php?tab=products&msg=error');
        exit;
    }

    $fileName = 'prod_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extMap[$mime];
    $destPath = $uploadDir . '/' . $fileName;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        error_log('Failed to move uploaded file to: ' . $destPath);
        header('Location: ../index.php?tab=products&msg=error');
        exit;
    }

    $movedFile = $destPath;
    $imagePath = 'uploads/products/' . $fileName;
}

try {
    $stmt = $pdo->prepare(
        "INSERT INTO products (name, category, price, mrp, stock, image_path)
         VALUES (:name, :category, :price, :mrp, :stock, :image_path)"
    );
    $stmt->execute([
        ':name'       => $name,
        ':category'   => $category,
        ':price'      => $price,
        ':mrp'        => $mrp,
        ':stock'      => $stock,
        ':image_path' => $imagePath,
    ]);

    header('Location: ../index.php?tab=products&msg=added');
    exit;
} catch (PDOException $e) {
    if ($movedFile !== null && is_file($movedFile)) {
        @unlink($movedFile);
    }
    error_log($e->getMessage());
    header('Location: ../index.php?tab=products&msg=error');
    exit;
}
