<?php
declare(strict_types=1);
session_start();

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
$queryStatus = (string) ($_GET['query_status'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShopIndia - Ethnic &amp; Formal Wear</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root { --shop-primary: #9f2089; }
        .brand-logo { color: var(--shop-primary); font-weight: 800; font-size: 1.75rem; letter-spacing: -0.5px; text-decoration: none; }
        .brand-logo span { color: #212529; }
        .text-shop { color: var(--shop-primary); }
        .search-input:focus { border-color: var(--shop-primary); box-shadow: 0 0 0 0.2rem rgba(159, 32, 137, 0.15); }
        .header-action-link { color: #333; text-decoration: none; font-size: 0.9rem; font-weight: 500; transition: color 0.2s; }
        .header-action-link:hover { color: var(--shop-primary); }
        .cat-nav { overflow-x: auto; white-space: nowrap; scrollbar-width: none; }
        .cat-nav::-webkit-scrollbar { display: none; }
        .cat-nav .nav-link { color: #333; font-size: 0.92rem; font-weight: 500; padding: 0.7rem 1rem; border-bottom: 2px solid transparent; }
        .cat-nav .nav-link:hover, .cat-nav .nav-link.active { color: var(--shop-primary); border-bottom-color: var(--shop-primary); }
        .bg-shop { background-color: var(--shop-primary); }
        .category-card, .product-card { transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .category-card:hover, .product-card:hover { transform: translateY(-4px); box-shadow: 0 0.5rem 1.2rem rgba(0, 0, 0, 0.12) !important; }
    </style>
</head>

<body class="bg-light">
    <div class="bg-shop text-white text-center py-1 small">
        Free Delivery on Orders Above ₹999 | Cash on Delivery Available
    </div>

    <header class="sticky-top bg-white border-bottom shadow-sm">
        <nav class="navbar navbar-expand-lg navbar-light py-2">
            <div class="container-xl">
                <a class="brand-logo me-lg-4" href="#">Shop<span>India</span></a>
                <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#shopHeaderMenu">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="shopHeaderMenu">
                    <form class="d-flex flex-grow-1 mx-lg-4 my-2 my-lg-0" style="max-width: 480px;" onsubmit="event.preventDefault();">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input class="form-control border-start-0 search-input" type="search" placeholder="Search Coat Pant, Blazer, Kurti, Suit Set...">
                        </div>
                    </form>
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-2 gap-lg-4">
                        <li class="nav-item"><a class="header-action-link d-flex align-items-center gap-1" href="#"><i class="bi bi-truck fs-5"></i><span>Track Order</span></a></li>
                        <li class="nav-item">
                            <a class="header-action-link d-flex align-items-center gap-1" href="#queryModal"
                                data-bs-toggle="modal" data-bs-target="#queryModal">
                                <i class="bi bi-chat-dots fs-5"></i>
                                <span>Ask Query</span>
                            </a>
                        </li>
                        <li class="nav-item"><a class="header-action-link d-flex flex-lg-column align-items-center gap-1 gap-lg-0" href="#"><i class="bi bi-heart fs-5"></i><small>Wishlist</small></a></li>
                        <li class="nav-item"><a class="header-action-link d-flex flex-lg-column align-items-center gap-1 gap-lg-0" href="admin/login.php"><i class="bi bi-person fs-5"></i><small>Admin</small></a></li>
                        <li class="nav-item">
                            <a class="header-action-link d-flex flex-lg-column align-items-center gap-1 gap-lg-0 position-relative" href="#cartOffcanvas" data-bs-toggle="offcanvas" role="button">
                                <span class="position-relative">
                                    <i class="bi bi-bag fs-5"></i>
                                    <span id="headerCartBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-shop" style="font-size: 0.65rem;">0</span>
                                </span>
                                <small>Cart</small>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
        <div class="border-top bg-white">
            <div class="container-xl">
                <ul class="nav cat-nav justify-content-lg-center flex-nowrap">
                    <li class="nav-item"><a class="nav-link active" href="#">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#coat-pant">Coat Pant</a></li>
                    <li class="nav-item"><a class="nav-link" href="#blazer">Blazer</a></li>
                    <li class="nav-item"><a class="nav-link" href="#kurta-pajama">Kurta Pajama</a></li>
                    <li class="nav-item"><a class="nav-link" href="#kurti">Kurti</a></li>
                    <li class="nav-item"><a class="nav-link" href="#suit-set">Suit Set</a></li>
                    <li class="nav-item"><a class="nav-link text-danger fw-semibold" href="#all-products">New Arrivals</a></li>
                </ul>
            </div>
        </div>
    </header>

    <?php if ($queryStatus === 'sent'): ?>
      <div class="container-xl mt-3"><div class="alert alert-success alert-dismissible fade show py-2 small mb-0">Aapki query submit ho gayi hai. Hum jald sampark karenge.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>
    <?php elseif ($queryStatus === 'invalid'): ?>
      <div class="container-xl mt-3"><div class="alert alert-warning alert-dismissible fade show py-2 small mb-0">Kripya valid naam, phone number aur message bharhein.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>
    <?php elseif ($queryStatus === 'error'): ?>
      <div class="container-xl mt-3"><div class="alert alert-danger alert-dismissible fade show py-2 small mb-0">Query submit nahi ho saki. Dobara try karein.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>
    <?php endif; ?>

    <section class="container-xl my-3 my-md-4">
        <div id="heroCarousel" class="carousel slide carousel-fade rounded-4 overflow-hidden shadow-sm" data-bs-ride="carousel" data-bs-interval="4000">
            <div class="carousel-indicators">
                <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
                <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
                <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
            </div>
            <div class="carousel-inner">
                <div class="carousel-item active">
                    <div class="row g-0 align-items-center text-white" style="background: linear-gradient(120deg, #1f1c2c, #4a3f5c); min-height: 360px;">
                        <div class="col-md-6 p-4 p-md-5 text-center text-md-start">
                            <span class="badge bg-warning text-dark mb-2 px-3 py-2 rounded-pill">Men's Wedding &amp; Party Wear</span>
                            <h1 class="fw-bold display-6 mb-2">Premium Coat Pant &amp; Blazers</h1>
                            <p class="lead fs-6 opacity-75 mb-4">Sharp tailoring, comfortable fabric, aur unbeatable festive prices. Starting at ₹2,499.</p>
                            <a href="#coat-pant" class="btn btn-light fw-semibold px-4 py-2 rounded-pill">Shop Men's Formal <i class="bi bi-arrow-right ms-1"></i></a>
                        </div>
                        <div class="col-md-6 d-none d-md-flex justify-content-center align-items-end h-100 p-4">
                            <img src="https://placehold.co/500x340/2d283e/ffffff?text=Coat+Pant+%26+Blazer+Image" class="img-fluid rounded-3 shadow" alt="Men's Coat Pant and Blazer">
                        </div>
                    </div>
                </div>
                <div class="carousel-item">
                    <div class="row g-0 align-items-center text-white" style="background: linear-gradient(120deg, #9f2089, #d4429e); min-height: 360px;">
                        <div class="col-md-6 p-4 p-md-5 text-center text-md-start">
                            <span class="badge bg-light text-dark mb-2 px-3 py-2 rounded-pill">New Festive Collection</span>
                            <h1 class="fw-bold display-6 mb-2">Stylish Kurti &amp; Suit Sets</h1>
                            <p class="lead fs-6 opacity-75 mb-4">Daily wear se lekar shaadi-party tak ke elegant cotton aur silk suit sets. Starting at ₹599.</p>
                            <a href="#kurti" class="btn btn-light fw-semibold px-4 py-2 rounded-pill" style="color: #9f2089;">Shop Women's Ethnic <i class="bi bi-arrow-right ms-1"></i></a>
                        </div>
                        <div class="col-md-6 d-none d-md-flex justify-content-center align-items-end h-100 p-4">
                            <img src="https://placehold.co/500x340/7a1669/ffffff?text=Kurti+%26+Suit+Set+Image" class="img-fluid rounded-3 shadow" alt="Women's Kurti and Suit Set">
                        </div>
                    </div>
                </div>
                <div class="carousel-item">
                    <div class="row g-0 align-items-center text-white" style="background: linear-gradient(120deg, #0f3d3e, #1f6f78); min-height: 360px;">
                        <div class="col-md-6 p-4 p-md-5 text-center text-md-start">
                            <span class="badge bg-info text-dark mb-2 px-3 py-2 rounded-pill">Traditional Ethnic Wear</span>
                            <h1 class="fw-bold display-6 mb-2">Royal Kurta Pajama Sets</h1>
                            <p class="lead fs-6 opacity-75 mb-4">Festivals aur wedding functions ke liye classic designs aur rich colors. Starting at ₹999.</p>
                            <a href="#kurta-pajama" class="btn btn-light fw-semibold px-4 py-2 rounded-pill text-dark">Explore Collection <i class="bi bi-arrow-right ms-1"></i></a>
                        </div>
                        <div class="col-md-6 d-none d-md-flex justify-content-center align-items-end h-100 p-4">
                            <img src="https://placehold.co/500x340/0a2a2b/ffffff?text=Kurta+Pajama+Image" class="img-fluid rounded-3 shadow" alt="Men's Kurta Pajama">
                        </div>
                    </div>
                </div>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
            <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
        </div>
    </section>

    <section class="container-xl my-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0">Shop by Category</h4>
            <a href="#all-products" class="text-decoration-none fw-semibold small" style="color: var(--shop-primary);">View All <i class="bi bi-chevron-right"></i></a>
        </div>
        <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-5 g-3 text-center">
            <div class="col" id="coat-pant"><a href="#all-products" class="text-decoration-none text-dark"><div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden category-card"><img src="https://placehold.co/300x260/2d283e/ffffff?text=Coat+Pant" class="card-img-top" alt="Coat Pant" style="height: 170px; object-fit: cover;"><div class="card-body py-2"><h6 class="fw-semibold mb-0">Coat Pant</h6><small class="text-muted">Starting ₹2,499</small></div></div></a></div>
            <div class="col" id="blazer"><a href="#all-products" class="text-decoration-none text-dark"><div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden category-card"><img src="https://placehold.co/300x260/3a3b5c/ffffff?text=Blazer" class="card-img-top" alt="Blazer" style="height: 170px; object-fit: cover;"><div class="card-body py-2"><h6 class="fw-semibold mb-0">Blazer</h6><small class="text-muted">Starting ₹1,699</small></div></div></a></div>
            <div class="col" id="kurta-pajama"><a href="#all-products" class="text-decoration-none text-dark"><div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden category-card"><img src="https://placehold.co/300x260/0f3d3e/ffffff?text=Kurta+Pajama" class="card-img-top" alt="Kurta Pajama" style="height: 170px; object-fit: cover;"><div class="card-body py-2"><h6 class="fw-semibold mb-0">Kurta Pajama</h6><small class="text-muted">Starting ₹999</small></div></div></a></div>
            <div class="col" id="kurti"><a href="#all-products" class="text-decoration-none text-dark"><div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden category-card"><img src="https://placehold.co/300x260/9f2089/ffffff?text=Kurti" class="card-img-top" alt="Kurti" style="height: 170px; object-fit: cover;"><div class="card-body py-2"><h6 class="fw-semibold mb-0">Kurti</h6><small class="text-muted">Starting ₹499</small></div></div></a></div>
            <div class="col" id="suit-set"><a href="#all-products" class="text-decoration-none text-dark"><div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden category-card"><img src="https://placehold.co/300x260/c2185b/ffffff?text=Suit+Set" class="card-img-top" alt="Suit Set" style="height: 170px; object-fit: cover;"><div class="card-body py-2"><h6 class="fw-semibold mb-0">Suit Set</h6><small class="text-muted">Starting ₹899</small></div></div></a></div>
        </div>
    </section>

    <section id="all-products" class="container-xl my-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h4 class="fw-bold mb-0">Products For You</h4>
            <div class="d-flex gap-2 overflow-x-auto pb-1">
                <button class="btn btn-sm rounded-pill text-white" style="background-color: var(--shop-primary);">All</button>
                <button class="btn btn-sm btn-outline-secondary rounded-pill">Men</button>
                <button class="btn btn-sm btn-outline-secondary rounded-pill">Women</button>
                <button class="btn btn-sm btn-outline-secondary rounded-pill">Under ₹999</button>
            </div>
        </div>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
            <div class="col"><div class="card h-100 border shadow-sm rounded-3 overflow-hidden product-card"><div class="position-relative"><img src="https://placehold.co/400x460/2d283e/ffffff?text=Men+3-Piece+Coat+Pant" class="card-img-top" alt="Navy Blue Coat Pant" style="height: 240px; object-fit: cover;"><span class="badge bg-danger position-absolute top-0 start-0 m-2">35% OFF</span></div><div class="card-body p-2 p-md-3 d-flex flex-column"><h6 class="card-title text-truncate mb-1 fw-normal text-muted">Men's Slim Fit 3-Piece Coat Pant Set</h6><div class="d-flex align-items-baseline gap-2 mb-1"><span class="fw-bold fs-5">₹2,599</span><small class="text-muted text-decoration-line-through">₹3,999</small></div><div class="d-flex align-items-center gap-2 mb-3"><span class="badge bg-success rounded-pill px-2 py-1" style="font-size: 0.75rem;">4.4 <i class="bi bi-star-fill ms-1" style="font-size: 0.6rem;"></i></span><small class="text-muted" style="font-size: 0.75rem;">(128 Reviews)</small></div><button class="btn btn-sm w-100 mt-auto fw-semibold text-white" style="background-color: var(--shop-primary);"><i class="bi bi-bag-plus me-1"></i> Add to Cart</button></div></div></div>
            <div class="col"><div class="card h-100 border shadow-sm rounded-3 overflow-hidden product-card"><div class="position-relative"><img src="https://placehold.co/400x460/3a3b5c/ffffff?text=Men+Party+Blazer" class="card-img-top" alt="Black Party Blazer" style="height: 240px; object-fit: cover;"><span class="badge bg-danger position-absolute top-0 start-0 m-2">40% OFF</span></div><div class="card-body p-2 p-md-3 d-flex flex-column"><h6 class="card-title text-truncate mb-1 fw-normal text-muted">Men's Solid Single Breasted Blazer</h6><div class="d-flex align-items-baseline gap-2 mb-1"><span class="fw-bold fs-5">₹1,799</span><small class="text-muted text-decoration-line-through">₹2,999</small></div><div class="d-flex align-items-center gap-2 mb-3"><span class="badge bg-success rounded-pill px-2 py-1" style="font-size: 0.75rem;">4.2 <i class="bi bi-star-fill ms-1" style="font-size: 0.6rem;"></i></span><small class="text-muted" style="font-size: 0.75rem;">(84 Reviews)</small></div><button class="btn btn-sm w-100 mt-auto fw-semibold text-white" style="background-color: var(--shop-primary);"><i class="bi bi-bag-plus me-1"></i> Add to Cart</button></div></div></div>
            <div class="col"><div class="card h-100 border shadow-sm rounded-3 overflow-hidden product-card"><div class="position-relative"><img src="https://placehold.co/400x460/9f2089/ffffff?text=Cotton+Printed+Kurti" class="card-img-top" alt="Cotton Printed Kurti" style="height: 240px; object-fit: cover;"><span class="badge bg-danger position-absolute top-0 start-0 m-2">50% OFF</span></div><div class="card-body p-2 p-md-3 d-flex flex-column"><h6 class="card-title text-truncate mb-1 fw-normal text-muted">Women's Pure Cotton Printed Kurti</h6><div class="d-flex align-items-baseline gap-2 mb-1"><span class="fw-bold fs-5">₹499</span><small class="text-muted text-decoration-line-through">₹999</small></div><div class="d-flex align-items-center gap-2 mb-3"><span class="badge bg-success rounded-pill px-2 py-1" style="font-size: 0.75rem;">4.5 <i class="bi bi-star-fill ms-1" style="font-size: 0.6rem;"></i></span><small class="text-muted" style="font-size: 0.75rem;">(310 Reviews)</small></div><button class="btn btn-sm w-100 mt-auto fw-semibold text-white" style="background-color: var(--shop-primary);"><i class="bi bi-bag-plus me-1"></i> Add to Cart</button></div></div></div>
            <div class="col"><div class="card h-100 border shadow-sm rounded-3 overflow-hidden product-card"><div class="position-relative"><img src="https://placehold.co/400x460/c2185b/ffffff?text=Festive+Suit+Set" class="card-img-top" alt="Festive Suit Set" style="height: 240px; object-fit: cover;"><span class="badge bg-danger position-absolute top-0 start-0 m-2">42% OFF</span></div><div class="card-body p-2 p-md-3 d-flex flex-column"><h6 class="card-title text-truncate mb-1 fw-normal text-muted">Women's Embroidered Kurta Suit Set with Dupatta</h6><div class="d-flex align-items-baseline gap-2 mb-1"><span class="fw-bold fs-5">₹1,149</span><small class="text-muted text-decoration-line-through">₹1,999</small></div><div class="d-flex align-items-center gap-2 mb-3"><span class="badge bg-success rounded-pill px-2 py-1" style="font-size: 0.75rem;">4.6 <i class="bi bi-star-fill ms-1" style="font-size: 0.6rem;"></i></span><small class="text-muted" style="font-size: 0.75rem;">(205 Reviews)</small></div><button class="btn btn-sm w-100 mt-auto fw-semibold text-white" style="background-color: var(--shop-primary);"><i class="bi bi-bag-plus me-1"></i> Add to Cart</button></div></div></div>
        </div>
    </section>

    <footer class="bg-white border-top mt-5 pt-5 pb-4">
        <div class="container-xl">
            <div class="row g-4 pb-4">
                <div class="col-lg-4">
                    <a class="brand-logo d-inline-block mb-2" href="#">Shop<span>India</span></a>
                    <p class="small text-muted mb-3">
                        Men's formal &amp; wedding wear (Coat Pant, Blazer, Kurta Pajama) aur Women's ethnic collections
                        (Kurti, Suit Set) ke liye trusted online storefront.
                    </p>
                    <div class="d-flex gap-2">
                        <a href="https://wa.me/919876543210" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success rounded-circle" title="WhatsApp Support"><i class="bi bi-whatsapp"></i></a>
                        <a href="#queryModal" data-bs-toggle="modal" data-bs-target="#queryModal" class="btn btn-sm btn-outline-secondary rounded-circle" title="Ask a Question"><i class="bi bi-chat-dots"></i></a>
                        <a href="admin/login.php" class="btn btn-sm btn-outline-dark rounded-circle" title="Admin Panel"><i class="bi bi-shield-lock"></i></a>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <h6 class="fw-bold small text-uppercase mb-3">Categories</h6>
                    <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                        <li><a href="#coat-pant" class="header-action-link">Coat Pant</a></li>
                        <li><a href="#blazer" class="header-action-link">Blazer</a></li>
                        <li><a href="#kurta-pajama" class="header-action-link">Kurta Pajama</a></li>
                        <li><a href="#kurti" class="header-action-link">Kurti</a></li>
                        <li><a href="#suit-set" class="header-action-link">Suit Set</a></li>
                    </ul>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <h6 class="fw-bold small text-uppercase mb-3">Customer Care</h6>
                    <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                        <li><a href="#queryModal" data-bs-toggle="modal" data-bs-target="#queryModal" class="header-action-link"><i class="bi bi-chat-dots me-1 text-shop"></i>Ask a Question</a></li>
                        <li><a href="#cartOffcanvas" data-bs-toggle="offcanvas" class="header-action-link">Shopping Cart</a></li>
                        <li><a href="#all-products" class="header-action-link">New Arrivals</a></li>
                        <li><a href="admin/login.php" class="header-action-link">Admin Login</a></li>
                    </ul>
                </div>
                <div class="col-md-4 col-lg-3">
                    <h6 class="fw-bold small text-uppercase mb-3">Store Promises</h6>
                    <ul class="list-unstyled small text-muted d-flex flex-column gap-2 mb-0">
                        <li><i class="bi bi-truck me-2 text-success"></i>Free Delivery above ₹999</li>
                        <li><i class="bi bi-cash-stack me-2 text-success"></i>Cash on Delivery Available</li>
                        <li><i class="bi bi-arrow-repeat me-2 text-success"></i>Easy Size &amp; Exchange Help</li>
                        <li><i class="bi bi-geo-alt me-2 text-shop"></i>Roorkee &amp; Pan-India Dispatch</li>
                    </ul>
                </div>
            </div>
            <hr class="my-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
                <div>&copy; <?= date('Y') ?> ShopIndia. All rights reserved.</div>
                <div>Crafted with Bootstrap 5 &amp; PHP</div>
            </div>
        </div>
    </footer>

    <div class="offcanvas offcanvas-end" tabindex="-1" id="cartOffcanvas">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold"><i class="bi bi-bag me-2" style="color: var(--shop-primary);"></i>Your Cart (<span id="cartDrawerCount">0</span>)</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-3">
            <div id="cartItemsContainer" class="flex-grow-1 overflow-auto"></div>
            <div class="border-top pt-3 mt-2">
                <div class="d-flex justify-content-between small text-muted mb-1"><span>Subtotal</span><span id="cartSubtotal">₹0</span></div>
                <div class="d-flex justify-content-between small text-muted mb-2"><span>Delivery</span><span id="cartDelivery" class="text-success fw-semibold">FREE</span></div>
                <div class="d-flex justify-content-between fw-bold fs-5 mb-3"><span>Total</span><span id="cartTotal">₹0</span></div>
                <button type="button" class="btn w-100 fw-semibold text-white mb-2"
                    style="background-color: var(--shop-primary);"
                    data-bs-toggle="modal" data-bs-target="#checkoutModal"
                    onclick="prepareCheckoutModal()">
                    <i class="bi bi-bag-check me-1"></i> Place Order / Checkout
                </button>
                <button type="button" class="btn btn-success w-100 fw-semibold" onclick="orderOnWhatsApp()"><i class="bi bi-whatsapp me-1"></i> Order via WhatsApp</button>
            </div>
        </div>
    </div>

    <div class="modal fade" id="productDetailModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content rounded-4 overflow-hidden border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Product Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-4 align-items-center">
                        <div class="col-md-5 text-center"><img id="modalProductImg" src="" alt="Product Preview" class="img-fluid rounded-3 border" style="max-height: 320px; object-fit: cover;"></div>
                        <div class="col-md-7">
                            <span id="modalProductBadge" class="badge bg-danger mb-2">35% OFF</span>
                            <h4 id="modalProductTitle" class="fw-bold mb-2">Product Name</h4>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="badge bg-success rounded-pill px-2 py-1"><span id="modalProductRating">4.4</span> <i class="bi bi-star-fill ms-1" style="font-size: 0.65rem;"></i></span>
                                <small id="modalProductReviews" class="text-muted">(128 Reviews)</small>
                            </div>
                            <div class="d-flex align-items-baseline gap-2 mb-3">
                                <span id="modalProductPrice" class="fw-bold fs-3">₹2,599</span>
                                <small id="modalProductMrp" class="text-muted text-decoration-line-through">₹3,999</small>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold small d-block mb-2">Select Size:</label>
                                <div class="d-flex flex-wrap gap-2" id="sizeSelectorGroup">
                                    <button type="button" class="btn btn-outline-dark btn-sm px-3 size-btn" data-size="S">S</button>
                                    <button type="button" class="btn btn-dark btn-sm px-3 size-btn active" data-size="M">M</button>
                                    <button type="button" class="btn btn-outline-dark btn-sm px-3 size-btn" data-size="L">L</button>
                                    <button type="button" class="btn btn-outline-dark btn-sm px-3 size-btn" data-size="XL">XL</button>
                                    <button type="button" class="btn btn-outline-dark btn-sm px-3 size-btn" data-size="XXL">XXL</button>
                                </div>
                            </div>
                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <button type="button" id="modalAddToCartBtn" class="btn fw-semibold text-white flex-grow-1 py-2" style="background-color: var(--shop-primary);"><i class="bi bi-bag-plus me-1"></i> Add to Cart</button>
                                <button type="button" id="modalWhatsAppBtn" class="btn btn-success fw-semibold py-2"><i class="bi bi-whatsapp me-1"></i> Buy Now</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="queryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Ask a Question</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="submit_query.php" method="POST">
                    <div class="modal-body p-4">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Your Name</label>
                            <input type="text" name="name" class="form-control" required maxlength="120">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">WhatsApp / Phone Number</label>
                            <input type="tel" name="phone" class="form-control" placeholder="9876543210" required maxlength="20">
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">Message</label>
                            <textarea name="message" rows="3" class="form-control"
                                placeholder="Size, fabric, delivery ya bulk order ke baare mein poochein..." required maxlength="2000"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn text-white fw-semibold" style="background-color: var(--shop-primary);">
                            Send Query
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="checkoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Checkout Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="checkoutForm">
                    <div class="modal-body p-4">
                        <div id="checkoutAlert" class="alert d-none small py-2"></div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Full Name</label>
                            <input type="text" name="name" class="form-control" required maxlength="120">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Phone / WhatsApp</label>
                            <input type="tel" name="phone" class="form-control" placeholder="9876543210" required maxlength="20">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">City</label>
                            <input type="text" name="city" class="form-control" placeholder="Roorkee" required maxlength="80">
                        </div>
                        <div class="border-top pt-3 small">
                            <div class="d-flex justify-content-between text-muted">
                                <span>Items</span>
                                <span id="checkoutItemCount">0</span>
                            </div>
                            <div class="d-flex justify-content-between fw-bold fs-6 mt-1">
                                <span>Payable Total</span>
                                <span id="checkoutTotal">₹0</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="checkoutSubmitBtn" class="btn text-white fw-semibold"
                            style="background-color: var(--shop-primary);">
                            Place Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const CART_STORAGE_KEY = 'shopindia_cart_v1';
        const STORE_CSRF_TOKEN = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let cart = [];
        let selectedProduct = null;
        let selectedSize = 'M';

        function escapeHtml(str) {
            return String(str).replace(/[&<>"']/g, (ch) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[ch]));
        }

        function loadCart() {
            try {
                const raw = localStorage.getItem(CART_STORAGE_KEY);
                const parsed = raw ? JSON.parse(raw) : [];
                cart = Array.isArray(parsed) ? parsed : [];
            } catch { cart = []; }
        }

        function saveCart() {
            try { localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cart)); } catch {}
        }

        function addToCart(item) {
            const existing = cart.find((entry) => entry.name === item.name && entry.size === item.size);
            if (existing) existing.qty += item.qty || 1;
            else cart.push({ name: item.name, size: item.size || 'M', price: item.price, img: item.img, qty: item.qty || 1 });
            saveCart();
            updateCartUI();
        }

        document.querySelectorAll('.product-card').forEach((card) => {
            const title = card.querySelector('.card-title')?.innerText.trim() || 'Product';
            const lower = title.toLowerCase();
            const price = parseInt((card.querySelector('.fs-5')?.innerText || '0').replace(/[₹,]/g, ''), 10) || 0;
            card.dataset.price = String(price);
            card.dataset.gender = lower.includes("men's") || lower.includes('coat pant') || lower.includes('blazer')
                ? 'men'
                : (lower.includes("women's") || lower.includes('kurti') || lower.includes('suit') ? 'women' : 'all');

            const addBtn = card.querySelector('button.btn-sm.w-100');
            if (addBtn) {
                addBtn.addEventListener('click', () => {
                    addToCart({ name: title, size: 'M', price, img: card.querySelector('img')?.src || '', qty: 1 });
                    bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('cartOffcanvas')).show();
                });
            }
        });

        function changeQty(index, delta) {
            if (!cart[index]) return;
            cart[index].qty += delta;
            if (cart[index].qty <= 0) cart.splice(index, 1);
            saveCart();
            updateCartUI();
        }

        function removeItem(index) {
            cart.splice(index, 1);
            saveCart();
            updateCartUI();
        }

        function updateCartUI() {
            const container = document.getElementById('cartItemsContainer');
            const totalItems = cart.reduce((sum, item) => sum + item.qty, 0);
            const subtotal = cart.reduce((sum, item) => sum + item.price * item.qty, 0);
            const delivery = subtotal === 0 || subtotal >= 999 ? 0 : 79;

            document.getElementById('headerCartBadge').innerText = totalItems;
            document.getElementById('cartDrawerCount').innerText = totalItems;
            document.getElementById('cartSubtotal').innerText = '₹' + subtotal.toLocaleString('en-IN');
            document.getElementById('cartDelivery').innerText = delivery === 0 ? 'FREE' : '₹' + delivery;
            document.getElementById('cartTotal').innerText = '₹' + (subtotal + delivery).toLocaleString('en-IN');

            if (cart.length === 0) {
                container.innerHTML = '<div class="text-center text-muted py-5"><i class="bi bi-bag-x display-4 opacity-50"></i><p class="mt-2 mb-0 fw-semibold">Aapka cart khaali hai</p></div>';
                return;
            }

            container.innerHTML = cart.map((item, i) => `
                <div class="d-flex gap-3 align-items-center border-bottom pb-3 mb-3">
                    <img src="${escapeHtml(item.img)}" alt="${escapeHtml(item.name)}" class="rounded-2 border" style="width: 65px; height: 75px; object-fit: cover;">
                    <div class="flex-grow-1">
                        <div class="small fw-semibold text-truncate" style="max-width: 175px;">${escapeHtml(item.name)}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">Size: ${escapeHtml(item.size)}</div>
                        <div class="fw-bold small mb-2">₹${(item.price * item.qty).toLocaleString('en-IN')}</div>
                        <div class="d-flex align-items-center gap-2">
                            <button class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="changeQty(${i}, -1)">-</button>
                            <span class="small fw-semibold">${item.qty}</span>
                            <button class="btn btn-outline-secondary btn-sm py-0 px-2" onclick="changeQty(${i}, 1)">+</button>
                        </div>
                    </div>
                    <button class="btn btn-sm text-danger border-0" onclick="removeItem(${i})"><i class="bi bi-trash"></i></button>
                </div>
            `).join('');
        }

        function prepareCheckoutModal() {
            const alertBox = document.getElementById('checkoutAlert');
            alertBox.className = 'alert d-none small py-2';
            const totalItems = cart.reduce((sum, item) => sum + item.qty, 0);
            const subtotal = cart.reduce((sum, item) => sum + item.price * item.qty, 0);
            const delivery = subtotal === 0 || subtotal >= 999 ? 0 : 79;
            document.getElementById('checkoutItemCount').innerText = String(totalItems);
            document.getElementById('checkoutTotal').innerText = '₹' + (subtotal + delivery).toLocaleString('en-IN');
        }

        document.getElementById('checkoutForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const alertBox = document.getElementById('checkoutAlert');
            const submitBtn = document.getElementById('checkoutSubmitBtn');

            if (cart.length === 0) {
                alertBox.className = 'alert alert-warning small py-2';
                alertBox.innerText = 'Cart khaali hai. Pehle koi product add karein.';
                return;
            }

            const fd = new FormData(e.target);
            const payload = {
                csrf_token: STORE_CSRF_TOKEN,
                name: String(fd.get('name') || '').trim(),
                phone: String(fd.get('phone') || '').trim(),
                city: String(fd.get('city') || '').trim(),
                items: cart
            };

            submitBtn.disabled = true;
            submitBtn.innerText = 'Placing...';

            try {
                const res = await fetch('place_order.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    throw new Error(data.error || 'Order place nahi ho saka.');
                }

                cart = [];
                saveCart();
                updateCartUI();
                e.target.reset();
                prepareCheckoutModal();
                alertBox.className = 'alert alert-success small py-2';
                alertBox.innerHTML = `Order placed! Code: <strong>${escapeHtml(data.order_code)}</strong>`;
            } catch (err) {
                alertBox.className = 'alert alert-danger small py-2';
                alertBox.innerText = err.message || 'Network error.';
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerText = 'Place Order';
            }
        });

        function orderOnWhatsApp() {
            if (cart.length === 0) return alert('Pehle cart mein koi product add karein.');
            let message = 'Hi ShopIndia, mujhe yeh items order karne hain:\n\n';
            let total = 0;
            cart.forEach((item, i) => {
                const lineTotal = item.price * item.qty;
                total += lineTotal;
                message += `${i + 1}. ${item.name} (Size: ${item.size}, Qty: ${item.qty}) - ₹${lineTotal}\n`;
            });
            message += `\nTotal: ₹${total}`;
            window.open(`https://wa.me/919876543210?text=${encodeURIComponent(message)}`, '_blank');
        }

        document.querySelectorAll('.size-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.size-btn').forEach((b) => { b.classList.remove('btn-dark', 'active'); b.classList.add('btn-outline-dark'); });
                btn.classList.remove('btn-outline-dark');
                btn.classList.add('btn-dark', 'active');
                selectedSize = btn.getAttribute('data-size') || 'M';
            });
        });

        document.querySelectorAll('.product-card img, .product-card .card-title').forEach((el) => {
            el.style.cursor = 'pointer';
            el.addEventListener('click', () => {
                const card = el.closest('.product-card');
                const title = card.querySelector('.card-title').innerText.trim();
                const price = parseInt(card.dataset.price || '0', 10);
                selectedProduct = { name: title, price, img: card.querySelector('img').src };
                document.getElementById('modalProductTitle').innerText = title;
                document.getElementById('modalProductPrice').innerText = '₹' + price.toLocaleString('en-IN');
                document.getElementById('modalProductMrp').innerText = card.querySelector('.text-decoration-line-through')?.innerText || '';
                document.getElementById('modalProductBadge').innerText = card.querySelector('.badge.bg-danger')?.innerText || 'OFFER';
                document.getElementById('modalProductImg').src = selectedProduct.img;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('productDetailModal')).show();
            });
        });

        document.getElementById('modalAddToCartBtn').addEventListener('click', () => {
            if (!selectedProduct) return;
            addToCart({ name: selectedProduct.name, size: selectedSize, price: selectedProduct.price, img: selectedProduct.img, qty: 1 });
            bootstrap.Modal.getInstance(document.getElementById('productDetailModal')).hide();
            bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('cartOffcanvas')).show();
        });

        document.getElementById('modalWhatsAppBtn').addEventListener('click', () => {
            if (!selectedProduct) return;
            const msg = encodeURIComponent(`Hi ShopIndia, mujhe yeh product lena hai:\nItem: ${selectedProduct.name}\nSize: ${selectedSize}\nPrice: ₹${selectedProduct.price}`);
            window.open(`https://wa.me/919876543210?text=${msg}`, '_blank');
        });

        const filterButtons = document.querySelectorAll('#all-products .d-flex.gap-2 button');
        filterButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const label = btn.innerText.trim().toLowerCase();
                filterButtons.forEach((b) => { b.classList.remove('text-white'); b.style.backgroundColor = ''; b.classList.add('btn-outline-secondary'); });
                btn.classList.remove('btn-outline-secondary');
                btn.classList.add('text-white');
                btn.style.backgroundColor = 'var(--shop-primary)';
                document.querySelectorAll('#all-products .row .col').forEach((col) => {
                    const card = col.querySelector('.product-card');
                    if (!card) return;
                    const price = parseInt(card.dataset.price || '0', 10);
                    const gender = card.dataset.gender || 'all';
                    let show = true;
                    if (label === 'men') show = gender === 'men';
                    else if (label === 'women') show = gender === 'women';
                    else if (label.includes('999')) show = price < 1000;
                    col.style.display = show ? '' : 'none';
                });
            });
        });

        loadCart();
        updateCartUI();
    </script>
</body>

</html>
```[cite: 2]