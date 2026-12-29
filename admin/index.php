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
  die('$pdo initialize nahi hua. admin/db.php check karein.');
}

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
$adminName = (string) ($_SESSION['admin_name'] ?? 'Admin');

// Stats Queries
$stats = [
  'new_orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn(),
  'total_orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
  'cancelled_orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('Cancelled', 'Rejected')")->fetchColumn(),
  'new_users' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn(),
  'total_products' => (int) $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
  'low_stock' => (int) $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 5")->fetchColumn(),
  'gross_revenue' => (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM orders WHERE status = 'Accepted'")->fetchColumn(),
  'open_queries' => (int) $pdo->query("SELECT COUNT(*) FROM queries WHERE status <> 'Closed'")->fetchColumn(),
];

// Search filter (optional)
$search = trim((string) ($_GET['q'] ?? ''));

// Orders Query
if ($search !== '') {
  $orderStmt = $pdo->prepare(
    "SELECT id, order_code, customer_name, item_summary, amount, status, created_at
         FROM orders
         WHERE order_code LIKE :q OR customer_name LIKE :q OR item_summary LIKE :q
         ORDER BY id DESC"
  );
  $orderStmt->execute([':q' => '%' . $search . '%']);
  $orders = $orderStmt->fetchAll();
} else {
  $orders = $pdo->query(
    "SELECT id, order_code, customer_name, item_summary, amount, status, created_at
         FROM orders
         ORDER BY id DESC"
  )->fetchAll();
}

// Products Pagination & Filter
$perPage = 10;
$prodPage = max(1, (int) ($_GET['p_page'] ?? 1));
$prodCat = trim((string) ($_GET['cat'] ?? ''));

$where = [];
$params = [];

if ($search !== '') {
  $where[] = '(name LIKE :q OR category LIKE :q)';
  $params[':q'] = '%' . $search . '%';
}
if ($prodCat !== '') {
  $where[] = 'category = :cat';
  $params[':cat'] = $prodCat;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Total matching products count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products $whereSql");
$countStmt->execute($params);
$totalFilteredProducts = (int) $countStmt->fetchColumn();

$totalProdPages = max(1, (int) ceil($totalFilteredProducts / $perPage));
if ($prodPage > $totalProdPages) {
  $prodPage = $totalProdPages;
}
$offset = ($prodPage - 1) * $perPage;

// Paginated products fetch
$prodSql = "SELECT id, name, category, price, mrp, stock, image_path
            FROM products
            $whereSql
            ORDER BY id DESC
            LIMIT :limit OFFSET :offset";
$prodStmt = $pdo->prepare($prodSql);
foreach ($params as $key => $val) {
  $prodStmt->bindValue($key, $val, PDO::PARAM_STR);
}
$prodStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$prodStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$prodStmt->execute();
$products = $prodStmt->fetchAll();

function prodPageUrl(int $page, string $search, string $prodCat): string
{
  $qs = ['tab' => 'products', 'p_page' => $page];
  if ($search !== '')
    $qs['q'] = $search;
  if ($prodCat !== '')
    $qs['cat'] = $prodCat;
  return 'index.php?' . http_build_query($qs);
}

// Users Query (with order count)
$users = $pdo->query(
  "SELECT u.id, u.name, u.phone, u.city, COUNT(o.id) AS total_orders
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.id
     GROUP BY u.id
     ORDER BY u.id DESC"
)->fetchAll();

// Queries Query
$queries = $pdo->query(
  "SELECT id, name, phone, message, status, created_at
     FROM queries
     ORDER BY id DESC"
)->fetchAll();

$msg = (string) ($_GET['msg'] ?? '');
$messages = [
  'added' => ['success', 'Product database mein add ho gaya.'],
  'updated' => ['success', 'Product update ho gaya.'],
  'deleted' => ['warning', 'Product delete ho gaya.'],
  'order' => ['info', 'Order status update ho gaya.'],
  'error' => ['danger', 'Action complete nahi ho saka. Input/CSRF check karein.'],
];

function e(string $val): string
{
  return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}

function orderBadgeClass(string $status): string
{
  return match ($status) {
    'Accepted' => 'bg-success',
    'Pending' => 'bg-warning text-dark',
    'Rejected',
    'Cancelled' => 'bg-danger',
    default => 'bg-secondary',
  };
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin - ShopIndia</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    :root { --shop-primary: #9f2089; }
    .text-shop { color: var(--shop-primary); }
    .btn-shop { background-color: var(--shop-primary); color: #fff; }
    .btn-shop:hover { background-color: #821870; color: #fff; }
    .nav-pills .nav-link { color: #333; font-weight: 500; }
    .nav-pills .nav-link.active { background-color: var(--shop-primary); color: #fff; }
  </style>
</head>

<body class="bg-light">

  <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top px-3 shadow-sm">
    <div class="container-fluid">
      <a class="navbar-brand fw-bold fs-4 text-shop" href="index.php">
        Shop<span class="text-dark">India</span>
        <span class="badge bg-dark ms-1 fw-normal" style="font-size: 0.65rem;">ADMIN</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link active" href="index.php">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="../index.php" target="_blank">View Store</a></li>
          <li class="nav-item"><a class="nav-link text-danger" href="logout.php">Logout</a></li>
        </ul>
        <span class="navbar-text small text-muted me-3 d-none d-lg-inline">
          Hi, <strong><?= e($adminName) ?></strong>
        </span>
        <form class="d-flex" method="GET" action="index.php">
          <input type="hidden" name="tab" id="searchTabInput" value="<?= e((string) ($_GET['tab'] ?? 'dashboard')) ?>">
          <input class="form-control me-2" type="search" name="q" value="<?= e($search) ?>"
            placeholder="Search order / product">
          <button class="btn btn-outline-secondary" type="submit">Search</button>
        </form>
      </div>
    </div>
  </nav>

  <div class="container-fluid py-3">
    <?php if ($msg !== '' && isset($messages[$msg])): ?>
      <div class="alert alert-<?= e($messages[$msg][0]) ?> alert-dismissible fade show" role="alert">
        <?= e($messages[$msg][1]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <?php if ($search !== ''): ?>
      <div class="alert alert-light border d-flex justify-content-between align-items-center py-2">
        <span class="small">Showing search results for: <strong><?= e($search) ?></strong></span>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Clear</a>
      </div>
    <?php endif; ?>

    <div class="row g-3">
      <div class="col-md-3 col-lg-2">
        <div class="nav flex-column nav-pills bg-white p-2 rounded-3 shadow-sm gap-1" id="v-pills-tab" role="tablist"
          aria-orientation="vertical">
          <button class="nav-link active text-start" id="v-pills-dashboard-tab" data-bs-toggle="pill"
            data-bs-target="#v-pills-dashboard" type="button" role="tab">
            <i class="bi bi-speedometer2 me-2"></i>Dashboard
          </button>
          <button class="nav-link text-start d-flex align-items-center justify-content-between" id="v-pills-orders-tab"
            data-bs-toggle="pill" data-bs-target="#v-pills-orders" type="button" role="tab">
            <span><i class="bi bi-bag-check me-2"></i>Orders</span>
            <span class="badge bg-danger rounded-pill"><?= $stats['new_orders'] ?></span>
          </button>
          <button class="nav-link text-start d-flex align-items-center justify-content-between"
            id="v-pills-products-tab" data-bs-toggle="pill" data-bs-target="#v-pills-products" type="button" role="tab">
            <span><i class="bi bi-box-seam me-2"></i>Products</span>
            <?php if ($stats['low_stock'] > 0): ?>
              <span class="badge bg-warning text-dark rounded-pill"><?= $stats['low_stock'] ?></span>
            <?php endif; ?>
          </button>
          <button class="nav-link text-start" id="v-pills-users-tab" data-bs-toggle="pill"
            data-bs-target="#v-pills-users" type="button" role="tab">
            <i class="bi bi-people me-2"></i>Users
          </button>
          <button class="nav-link text-start d-flex align-items-center justify-content-between" id="v-pills-queries-tab"
            data-bs-toggle="pill" data-bs-target="#v-pills-queries" type="button" role="tab">
            <span><i class="bi bi-chat-dots me-2"></i>Queries</span>
            <?php if ($stats['open_queries'] > 0): ?>
              <span class="badge bg-secondary rounded-pill"><?= $stats['open_queries'] ?></span>
            <?php endif; ?>
          </button>
        </div>
      </div>

      <div class="col-md-9 col-lg-10">
        <div class="tab-content bg-white p-3 p-md-4 rounded-3 shadow-sm" id="v-pills-tabContent">

          <!-- 1. DASHBOARD -->
          <div class="tab-pane fade show active" id="v-pills-dashboard" role="tabpanel">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <h5 class="fw-bold mb-0">Dashboard Overview</h5>
              <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-shop" data-jump-tab="products">
                  <i class="bi bi-plus-circle me-1"></i>Add Product
                </button>
                <button type="button" class="btn btn-sm btn-outline-dark" data-jump-tab="orders">
                  Review Pending (<?= $stats['new_orders'] ?>)
                </button>
              </div>
            </div>

            <div class="row g-3 mb-4">
              <div class="col-6 col-md-4 col-xl">
                <div class="border rounded-3 p-3 bg-light h-100">
                  <div class="small text-muted">Pending Orders</div>
                  <h3 class="fw-bold text-primary mb-0"><?= $stats['new_orders'] ?></h3>
                </div>
              </div>
              <div class="col-6 col-md-4 col-xl">
                <div class="border rounded-3 p-3 bg-light h-100">
                  <div class="small text-muted">Accepted Revenue</div>
                  <h3 class="fw-bold text-success mb-0">₹<?= number_format($stats['gross_revenue'], 0) ?></h3>
                </div>
              </div>
              <div class="col-6 col-md-4 col-xl">
                <div class="border rounded-3 p-3 bg-light h-100">
                  <div class="small text-muted">Cancelled / Rejected</div>
                  <h3 class="fw-bold text-danger mb-0"><?= $stats['cancelled_orders'] ?></h3>
                </div>
              </div>
              <div class="col-6 col-md-6 col-xl">
                <div class="border rounded-3 p-3 bg-light h-100">
                  <div class="small text-muted">New Users (30d)</div>
                  <h3 class="fw-bold text-warning mb-0"><?= $stats['new_users'] ?></h3>
                </div>
              </div>
              <div class="col-12 col-md-6 col-xl">
                <div class="border rounded-3 p-3 bg-light h-100">
                  <div class="small text-muted">Products (Low Stock ≤5)</div>
                  <h3 class="fw-bold text-shop mb-0">
                    <?= $stats['total_products'] ?>
                    <small class="fs-6 text-muted fw-normal">(<?= $stats['low_stock'] ?> low)</small>
                  </h3>
                </div>
              </div>
            </div>

            <div class="row g-4">
              <div class="col-lg-8">
                <h6 class="fw-bold mb-2">Recent Orders</h6>
                <div class="table-responsive">
                  <table class="table table-sm table-hover align-middle">
                    <thead class="table-light small">
                      <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Item</th>
                        <th>Amount</th>
                        <th>Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (!$orders): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No orders yet.</td></tr>
                      <?php endif; ?>
                      <?php foreach (array_slice($orders, 0, 5) as $o): ?>
                        <tr>
                          <td class="fw-semibold"><?= e((string) $o['order_code']) ?></td>
                          <td><?= e((string) $o['customer_name']) ?></td>
                          <td><?= e((string) $o['item_summary']) ?></td>
                          <td class="fw-bold">₹<?= number_format((float) $o['amount'], 0) ?></td>
                          <td><span class="badge <?= orderBadgeClass((string) $o['status']) ?>"><?= e((string) $o['status']) ?></span></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
              <div class="col-lg-4">
                <h6 class="fw-bold mb-2">Recent Queries</h6>
                <div class="list-group list-group-flush border rounded-3">
                  <?php if (!$queries): ?>
                    <div class="list-group-item small text-muted">No customer queries.</div>
                  <?php endif; ?>
                  <?php foreach (array_slice($queries, 0, 4) as $q): ?>
                    <div class="list-group-item">
                      <div class="d-flex justify-content-between align-items-center">
                        <strong class="small"><?= e((string) $q['name']) ?></strong>
                        <span class="badge bg-warning text-dark"><?= e((string) $q['status']) ?></span>
                      </div>
                      <div class="small text-muted text-truncate mt-1"><?= e((string) $q['message']) ?></div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>

          <!-- 2. ORDERS -->
          <div class="tab-pane fade" id="v-pills-orders" role="tabpanel">
            <h5 class="fw-bold mb-3">Manage Orders</h5>
            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead class="table-light small">
                  <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Product &amp; Size</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!$orders): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No orders found.</td></tr>
                  <?php endif; ?>
                  <?php foreach ($orders as $o): ?>
                    <tr>
                      <td class="fw-semibold"><?= e((string) $o['order_code']) ?></td>
                      <td><?= e((string) $o['customer_name']) ?></td>
                      <td><?= e((string) $o['item_summary']) ?></td>
                      <td class="fw-bold">₹<?= number_format((float) $o['amount'], 0) ?></td>
                      <td><span class="badge <?= orderBadgeClass((string) $o['status']) ?>"><?= e((string) $o['status']) ?></span></td>
                      <td class="text-end text-nowrap">
                        <?php if ($o['status'] === 'Pending'): ?>
                          <form action="actions/update_order_status.php" method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                            <input type="hidden" name="status" value="Accepted">
                            <button type="submit" class="btn btn-sm btn-success">Accept</button>
                          </form>
                          <form action="actions/update_order_status.php" method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                            <input type="hidden" name="status" value="Rejected">
                            <button type="submit" class="btn btn-sm btn-danger">Reject</button>
                          </form>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- 3. PRODUCTS -->
          <div class="tab-pane fade" id="v-pills-products" role="tabpanel">
            <h5 class="fw-bold mb-3">Add New Product</h5>
            <form action="actions/add_product.php" method="POST" enctype="multipart/form-data"
              class="row g-3 border rounded-3 p-3 bg-light mb-4">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Product Name</label>
                <input type="text" name="name" class="form-control" required>
              </div>
              <div class="col-md-3">
                <label class="form-label small fw-semibold">Category</label>
                <select name="category" class="form-select" required>
                  <option value="">Select Category</option>
                  <option value="Coat Pant">Coat Pant</option>
                  <option value="Blazer">Blazer</option>
                  <option value="Kurta Pajama">Kurta Pajama</option>
                  <option value="Kurti">Kurti</option>
                  <option value="Suit Set">Suit Set</option>
                </select>
              </div>
              <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold">Price (₹)</label>
                <input type="number" name="price" class="form-control" min="1" required>
              </div>
              <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold">MRP (₹)</label>
                <input type="number" name="mrp" class="form-control" min="1" required>
              </div>
              <div class="col-md-3">
                <label class="form-label small fw-semibold">Stock Qty</label>
                <input type="number" name="stock" class="form-control" min="0" required>
              </div>
              <div class="col-md-9">
                <label class="form-label small fw-semibold">Product Image (JPG, PNG, WEBP — max 2MB)</label>
                <div class="d-flex align-items-center gap-3">
                  <img id="prodImgPreview" src="../uploads/products/default.png" alt="Preview"
                    class="rounded border bg-white" style="width: 56px; height: 64px; object-fit: cover;">
                  <input type="file" name="product_image" id="prodImgInput" class="form-control"
                    accept="image/jpeg,image/png,image/webp">
                </div>
              </div>
              <div class="col-12">
                <button type="submit" class="btn btn-shop fw-semibold px-4">
                  <i class="bi bi-plus-circle me-1"></i> Save Product
                </button>
              </div>
            </form>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 mb-2">
              <h6 class="fw-bold mb-0">
                All Products
                <span class="badge bg-light text-dark border ms-1"><?= $totalFilteredProducts ?></span>
              </h6>
              <form method="GET" action="index.php" class="d-flex flex-wrap gap-2">
                <input type="hidden" name="tab" value="products">
                <select name="cat" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                  <option value="">All Categories</option>
                  <?php foreach (['Coat Pant', 'Blazer', 'Kurta Pajama', 'Kurti', 'Suit Set'] as $catOpt): ?>
                    <option value="<?= e($catOpt) ?>" <?= $prodCat === $catOpt ? 'selected' : '' ?>>
                      <?= e($catOpt) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <div class="input-group input-group-sm" style="width: 240px;">
                  <input type="search" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Search name / category...">
                  <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
                  <?php if ($search !== '' || $prodCat !== ''): ?>
                    <a href="index.php?tab=products" class="btn btn-outline-danger" title="Clear"><i class="bi bi-x"></i></a>
                  <?php endif; ?>
                </div>
              </form>
            </div>

            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead class="table-light small">
                  <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th class="text-end">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!$products): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No products found.</td></tr>
                  <?php endif; ?>
                  <?php foreach ($products as $p): ?>
                    <?php $imgPath = trim((string) ($p['image_path'] ?? '')) ?: 'uploads/products/default.png'; ?>
                    <tr>
                      <td>
                        <a href="product_form.php?id=<?= (int) $p['id'] ?>"
                          class="d-flex align-items-center gap-2 text-decoration-none text-dark">
                          <img src="../<?= e($imgPath) ?>" alt="<?= e((string) $p['name']) ?>" class="rounded border"
                            style="width: 40px; height: 46px; object-fit: cover;">
                          <span class="fw-semibold"><?= e((string) $p['name']) ?></span>
                        </a>
                      </td>
                      <td><?= e((string) $p['category']) ?></td>
                      <td>₹<?= number_format((float) $p['price'], 0) ?></td>
                      <td><?= (int) $p['stock'] ?></td>
                      <td class="text-end text-nowrap">
                        <a href="product_form.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-primary">
                          <i class="bi bi-pencil"></i>
                        </a>
                        <form action="actions/delete_product.php" method="POST" class="d-inline"
                          onsubmit="return confirm('Delete this product?');">
                          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                          <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <?php if ($totalProdPages > 1): ?>
              <nav aria-label="Products pagination" class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted">
                  Page <strong><?= $prodPage ?></strong> of <strong><?= $totalProdPages ?></strong>
                  (Showing <?= count($products) ?> of <?= $totalFilteredProducts ?>)
                </small>
                <ul class="pagination pagination-sm mb-0">
                  <li class="page-item <?= $prodPage <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= e(prodPageUrl($prodPage - 1, $search, $prodCat)) ?>">Prev</a>
                  </li>
                  <?php
                    $start = max(1, $prodPage - 2);
                    $end = min($totalProdPages, $prodPage + 2);
                  ?>
                  <?php for ($i = $start; $i <= $end; $i++): ?>
                    <li class="page-item <?= $i === $prodPage ? 'active' : '' ?>">
                      <a class="page-link" href="<?= e(prodPageUrl($i, $search, $prodCat)) ?>"><?= $i ?></a>
                    </li>
                  <?php endfor; ?>
                  <li class="page-item <?= $prodPage >= $totalProdPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= e(prodPageUrl($prodPage + 1, $search, $prodCat)) ?>">Next</a>
                  </li>
                </ul>
              </nav>
            <?php endif; ?>
          </div>

          <!-- 4. USERS -->
          <div class="tab-pane fade" id="v-pills-users" role="tabpanel">
            <h5 class="fw-bold mb-3">Registered Users</h5>
            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead class="table-light small">
                  <tr>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>City</th>
                    <th>Orders</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($users as $u): ?>
                    <tr>
                      <td class="fw-semibold"><?= e((string) $u['name']) ?></td>
                      <td><?= e((string) $u['phone']) ?></td>
                      <td><?= e((string) $u['city']) ?></td>
                      <td><?= (int) $u['total_orders'] ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- 5. QUERIES -->
          <div class="tab-pane fade" id="v-pills-queries" role="tabpanel">
            <h5 class="fw-bold mb-3">Customer Queries</h5>
            <div class="table-responsive">
              <table class="table table-hover align-middle">
                <thead class="table-light small">
                  <tr>
                    <th>Name</th>
                    <th>Message</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($queries as $q): ?>
                    <tr>
                      <td class="fw-semibold"><?= e((string) $q['name']) ?></td>
                      <td><?= e((string) $q['message']) ?></td>
                      <td><span class="badge bg-warning text-dark"><?= e((string) $q['status']) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function activateTab(tabName) {
      const tabBtn = document.querySelector(`#v-pills-${tabName}-tab`);
      if (!tabBtn) return;
      bootstrap.Tab.getOrCreateInstance(tabBtn).show();
      const hiddenTab = document.getElementById('searchTabInput');
      if (hiddenTab) hiddenTab.value = tabName;
    }

    const prodImgInput = document.getElementById('prodImgInput');
    if (prodImgInput) {
      prodImgInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (!file) return;
        if (file.size > 2 * 1024 * 1024) {
          alert('Image 2MB se chhoti honi chahiye.');
          e.target.value = '';
          return;
        }
        const reader = new FileReader();
        reader.onload = () => {
          document.getElementById('prodImgPreview').src = reader.result;
        };
        reader.readAsDataURL(file);
      });
    }

    document.querySelectorAll('[data-jump-tab]').forEach((btn) => {
      btn.addEventListener('click', () => activateTab(btn.getAttribute('data-jump-tab')));
    });

    const activeTabParam = new URLSearchParams(window.location.search).get('tab');
    if (activeTabParam) {
      activateTab(activeTabParam);
    }
  </script>
</body>

</html>
