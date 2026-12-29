<?php
declare(strict_types=1);

session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$dbFile = __DIR__ . '/db.php';
if (!is_file($dbFile)) {
    die('DB file nahi mili: ' . $dbFile);
}
require_once $dbFile;

if (!isset($pdo) || !($pdo instanceof PDO)) {
    die('$pdo initialize nahi hua.');
}

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

function e(string $val): string
{
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    header('Location: index.php?tab=products&msg=error');
    exit;
}

$allowedCategories = ['Coat Pant', 'Blazer', 'Kurta Pajama', 'Kurti', 'Suit Set'];
$errors = [];

$stmt = $pdo->prepare(
    'SELECT id, name, category, price, mrp, stock, image_path, created_at
     FROM products
     WHERE id = :id
     LIMIT 1'
);
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: index.php?tab=products&msg=error');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($postedToken) || !hash_equals($csrfToken, $postedToken)) {
        $errors[] = 'Invalid CSRF token. Page refresh karke dobara try karein.';
    } else {
        $name     = trim((string) ($_POST['name'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? ''));
        $price    = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_INT);
        $mrp      = filter_input(INPUT_POST, 'mrp', FILTER_VALIDATE_INT);
        $stock    = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);

        if ($name === '' || mb_strlen($name) > 180) {
            $errors[] = 'Valid product name zaroori hai.';
        }
        if (!in_array($category, $allowedCategories, true)) {
            $errors[] = 'Valid category select karein.';
        }
        if (!$price || $price < 1) {
            $errors[] = 'Price 1 ya usse zyada hona chahiye.';
        }
        if (!$mrp || $mrp < 1) {
            $errors[] = 'MRP 1 ya usse zyada hona chahiye.';
        }
        if ($stock === false || $stock === null || $stock < 0) {
            $errors[] = 'Stock 0 ya usse zyada hona chahiye.';
        }

        $newImagePath = (string) ($product['image_path'] ?: 'uploads/products/default.png');
        $movedFile = null;
        $oldImagePath = (string) ($product['image_path'] ?? '');

        if (
            !$errors &&
            isset($_FILES['product_image']) &&
            is_array($_FILES['product_image']) &&
            (int) ($_FILES['product_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {
            $uploadError = (int) ($_FILES['product_image']['error'] ?? UPLOAD_ERR_NO_FILE);
            $tmpPath     = (string) ($_FILES['product_image']['tmp_name'] ?? '');
            $fileSize    = (int) ($_FILES['product_image']['size'] ?? 0);

            if ($uploadError !== UPLOAD_ERR_OK || $tmpPath === '' || $fileSize <= 0 || $fileSize > 2 * 1024 * 1024) {
                $errors[] = 'Image 2MB se chhoti aur valid honi chahiye.';
            } elseif (!is_uploaded_file($tmpPath)) {
                $errors[] = 'Invalid upload source.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime  = $finfo->file($tmpPath);
                $extMap = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                ];

                if (!isset($extMap[$mime]) || getimagesize($tmpPath) === false) {
                    $errors[] = 'Sirf JPG, PNG ya WEBP image allow hai.';
                } else {
                    $uploadDir = __DIR__ . '/../uploads/products';
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                        $errors[] = 'Upload folder create nahi ho saka.';
                    } else {
                        $fileName = 'prod_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extMap[$mime];
                        $destPath = $uploadDir . '/' . $fileName;

                        if (!move_uploaded_file($tmpPath, $destPath)) {
                            $errors[] = 'Image save nahi ho saki.';
                        } else {
                            $movedFile = $destPath;
                            $newImagePath = 'uploads/products/' . $fileName;
                        }
                    }
                }
            }
        }

        if (!$errors) {
            try {
                $upd = $pdo->prepare(
                    'UPDATE products
                     SET name = :name,
                         category = :category,
                         price = :price,
                         mrp = :mrp,
                         stock = :stock,
                         image_path = :image_path
                     WHERE id = :id'
                );
                $upd->execute([
                    ':name'       => $name,
                    ':category'   => $category,
                    ':price'      => $price,
                    ':mrp'        => $mrp,
                    ':stock'      => $stock,
                    ':image_path' => $newImagePath,
                    ':id'         => $id,
                ]);

                if (
                    $movedFile !== null &&
                    $oldImagePath !== '' &&
                    $oldImagePath !== 'uploads/products/default.png' &&
                    str_starts_with($oldImagePath, 'uploads/products/')
                ) {
                    $oldFull = realpath(__DIR__ . '/../' . $oldImagePath);
                    $uploadsRoot = realpath(__DIR__ . '/../uploads/products');
                    if ($oldFull && $uploadsRoot && str_starts_with($oldFull, $uploadsRoot . DIRECTORY_SEPARATOR) && is_file($oldFull)) {
                        @unlink($oldFull);
                    }
                }

                header('Location: index.php?tab=products&msg=updated');
                exit;
            } catch (PDOException $e) {
                if ($movedFile !== null && is_file($movedFile)) {
                    @unlink($movedFile);
                }
                error_log($e->getMessage());
                $errors[] = 'Database update mein error aaya.';
            }
        }

        $product['name']       = $name;
        $product['category']   = $category;
        $product['price']      = (int) ($price ?: $product['price']);
        $product['mrp']        = (int) ($mrp ?: $product['mrp']);
        $product['stock']      = ($stock !== false && $stock !== null) ? (int) $stock : (int) $product['stock'];
        $product['image_path'] = $newImagePath;
    }
}

$imgSrc = trim((string) ($product['image_path'] ?? '')) ?: 'uploads/products/default.png';
$priceVal = (float) $product['price'];
$mrpVal   = (float) $product['mrp'];
$discount = ($mrpVal > $priceVal && $mrpVal > 0)
    ? (int) round((($mrpVal - $priceVal) / $mrpVal) * 100)
    : 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Product #<?= (int) $product['id'] ?> - ShopIndia Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    :root { --shop-primary: #9f2089; }
    .text-shop { color: var(--shop-primary); }
    .btn-shop { background-color: var(--shop-primary); color: #fff; }
    .btn-shop:hover { background-color: #821870; color: #fff; }
  </style>
</head>

<body class="bg-light">
  <nav class="navbar bg-white border-bottom sticky-top px-3 shadow-sm">
    <div class="container-xl">
      <a class="navbar-brand fw-bold text-shop" href="index.php?tab=products">
        <i class="bi bi-arrow-left me-1"></i> Back to Products
      </a>
      <span class="small text-muted">Product ID: #<?= (int) $product['id'] ?></span>
    </div>
  </nav>

  <div class="container-xl py-4">
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <ul class="mb-0 small">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
          <img id="previewImg" src="../<?= e($imgSrc) ?>" alt="<?= e((string) $product['name']) ?>"
            class="w-100 bg-white border-bottom" style="height: 320px; object-fit: cover;">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge bg-secondary"><?= e((string) $product['category']) ?></span>
              <?php if ($discount > 0): ?>
                <span class="badge bg-danger"><?= $discount ?>% OFF</span>
              <?php endif; ?>
            </div>
            <h5 class="fw-bold mb-2"><?= e((string) $product['name']) ?></h5>
            <div class="d-flex align-items-baseline gap-2 mb-2">
              <span class="fs-4 fw-bold text-shop">₹<?= number_format($priceVal, 0) ?></span>
              <small class="text-muted text-decoration-line-through">₹<?= number_format($mrpVal, 0) ?></small>
            </div>
            <div class="small text-muted">
              Stock: <strong><?= (int) $product['stock'] ?></strong> units
            </div>
            <?php if (!empty($product['created_at'])): ?>
              <div class="small text-muted mt-1">Added: <?= e((string) $product['created_at']) ?></div>
            <?php endif; ?>

            <hr>
            <form action="actions/delete_product.php" method="POST"
              onsubmit="return confirm('Kya aap sure hain ki is product ko permanently delete karna hai?');">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
              <button type="submit" class="btn btn-outline-danger w-100 fw-semibold">
                <i class="bi bi-trash me-1"></i> Delete Product
              </button>
            </form>
          </div>
        </div>
      </div>

      <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-4">
          <h5 class="fw-bold mb-3">Edit Product Details</h5>
          <form method="POST" enctype="multipart/form-data" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="col-md-7">
              <label class="form-label small fw-semibold">Product Name</label>
              <input type="text" name="name" class="form-control" value="<?= e((string) $product['name']) ?>" required>
            </div>

            <div class="col-md-5">
              <label class="form-label small fw-semibold">Category</label>
              <select name="category" class="form-select" required>
                <?php foreach ($allowedCategories as $cat): ?>
                  <option value="<?= e($cat) ?>" <?= $product['category'] === $cat ? 'selected' : '' ?>>
                    <?= e($cat) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-sm-4">
              <label class="form-label small fw-semibold">Selling Price (₹)</label>
              <input type="number" name="price" class="form-control" min="1" value="<?= (int) $product['price'] ?>" required>
            </div>

            <div class="col-sm-4">
              <label class="form-label small fw-semibold">MRP (₹)</label>
              <input type="number" name="mrp" class="form-control" min="1" value="<?= (int) $product['mrp'] ?>" required>
            </div>

            <div class="col-sm-4">
              <label class="form-label small fw-semibold">Stock Qty</label>
              <input type="number" name="stock" class="form-control" min="0" value="<?= (int) $product['stock'] ?>" required>
            </div>

            <div class="col-12">
              <label class="form-label small fw-semibold">Replace Image (Optional — JPG, PNG, WEBP, max 2MB)</label>
              <input type="file" name="product_image" id="editImgInput" class="form-control"
                accept="image/jpeg,image/png,image/webp">
            </div>

            <div class="col-12 d-flex gap-2 pt-2">
              <button type="submit" class="btn btn-shop fw-semibold px-4">
                <i class="bi bi-check2-circle me-1"></i> Save Changes
              </button>
              <a href="index.php?tab=products" class="btn btn-outline-secondary">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script>
    const editImgInput = document.getElementById('editImgInput');
    if (editImgInput) {
      editImgInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (!file) return;
        if (file.size > 2 * 1024 * 1024) {
          alert('Image 2MB se chhoti honi chahiye.');
          e.target.value = '';
          return;
        }
        const reader = new FileReader();
        reader.onload = () => {
          document.getElementById('previewImg').src = reader.result;
        };
        reader.readAsDataURL(file);
      });
    }
  </script>
</body>

</html>