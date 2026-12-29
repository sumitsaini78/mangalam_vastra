<?php
declare(strict_types=1);
session_start();

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$dbFile = __DIR__ . '/db.php';
if (!is_file($dbFile)) {
    die('DB file nahi mili: ' . $dbFile);
}
require_once $dbFile;

if (!isset($pdo) || !($pdo instanceof PDO)) {
    die('$pdo initialize nahi hua. admin/db.php check karein.');
}

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['csrf_token'] ?? '';
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!is_string($postedToken) || !hash_equals($csrfToken, $postedToken)) {
        $error = 'Invalid request token. Page refresh karke dobara try karein.';
    } elseif ($email === '' || $password === '') {
        $error = 'Email aur password dono zaroori hain.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'SELECT id, name, email, password_hash, is_active
                 FROM admins
                 WHERE email = :email
                 LIMIT 1'
            );
            $stmt->execute([':email' => $email]);
            $admin = $stmt->fetch();

            $isActive = !isset($admin['is_active']) || (int) $admin['is_active'] === 1;

            if (
                $admin &&
                $isActive &&
                password_verify($password, (string) $admin['password_hash'])
            ) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_name'] = (string) ($admin['name'] ?? 'Admin');
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: index.php');
                exit;
            }

            $error = 'Email ya password galat hai.';
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Login process mein problem aayi. Baad mein try karein.';
        }
    }
}

function e(string $val): string
{
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login - ShopIndia</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    :root {
      --shop-primary: #9f2089;
    }

    .text-shop {
      color: var(--shop-primary);
    }

    .btn-shop {
      background-color: var(--shop-primary);
      color: #fff;
    }

    .btn-shop:hover {
      background-color: #821870;
      color: #fff;
    }
  </style>
</head>

<body class="bg-light d-flex align-items-center min-vh-100">
  <div class="container py-4" style="max-width: 420px;">
    <div class="card border-0 shadow-sm rounded-4 p-4">
      <div class="text-center mb-4">
        <a class="fw-bold fs-3 text-decoration-none text-shop" href="../index.php">
          Shop<span class="text-dark">India</span>
        </a>
        <div class="small text-muted mt-1">Admin Panel Login</div>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 small" role="alert">
          <i class="bi bi-exclamation-circle me-1"></i><?= e($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="mb-3">
          <label for="adminEmail" class="form-label small fw-semibold">Admin Email</label>
          <input type="email" id="adminEmail" name="email" class="form-control"
            value="<?= e($email) ?>" required autofocus>
        </div>

        <div class="mb-3">
          <label for="adminPassword" class="form-label small fw-semibold">Password</label>
          <div class="input-group">
            <input type="password" id="adminPassword" name="password" class="form-control" required>
            <button class="btn btn-outline-secondary" type="button" id="togglePassBtn" aria-label="Show password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-shop w-100 fw-semibold py-2">
          <i class="bi bi-box-arrow-in-right me-1"></i> Login
        </button>
      </form>

      <div class="text-center mt-3">
        <a href="../index.php" class="small text-muted text-decoration-none">
          <i class="bi bi-arrow-left me-1"></i> Back to Store
        </a>
      </div>
    </div>
  </div>

  <script>
    const togglePassBtn = document.getElementById('togglePassBtn');
    const passInput = document.getElementById('adminPassword');
    if (togglePassBtn && passInput) {
      togglePassBtn.addEventListener('click', () => {
        const isPassword = passInput.type === 'password';
        passInput.type = isPassword ? 'text' : 'password';
        togglePassBtn.innerHTML = isPassword
          ? '<i class="bi bi-eye-slash"></i>'
          : '<i class="bi bi-eye"></i>';
      });
    }
  </script>
</body>

</html>
