<?php
$current_page = basename($_SERVER['PHP_SELF']);
$flash = get_flash();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title ?? 'Kopi Senja Kafe') ?> - Kopi Senja</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    :root {
      --espresso: #3E2723;
      --espresso-dark: #2C1A17;
      --caramel: #C67C4E;
      --caramel-hover: #A8643B;
      --cream-bg: #FAF7F2;
      --card-border: #ECE3D8;
    }
    body {
      background-color: var(--cream-bg);
      color: #2B211E;
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
    }
    .navbar-coffee {
      background: linear-gradient(90deg, var(--espresso-dark) 0%, var(--espresso) 100%);
      box-shadow: 0 2px 10px rgba(44, 26, 23, 0.16);
    }
    .navbar-coffee .nav-link {
      color: rgba(255, 248, 240, 0.82);
      font-weight: 500;
      border-radius: 8px;
      padding: 0.45rem 0.85rem;
      transition: all 0.15s ease;
    }
    .navbar-coffee .nav-link:hover,
    .navbar-coffee .nav-link.active {
      color: #fff;
      background-color: rgba(198, 124, 78, 0.28);
    }
    .btn-coffee {
      background-color: var(--caramel);
      border-color: var(--caramel);
      color: #fff;
      font-weight: 500;
    }
    .btn-coffee:hover {
      background-color: var(--caramel-hover);
      border-color: var(--caramel-hover);
      color: #fff;
    }
    .btn-outline-coffee {
      border-color: var(--espresso);
      color: var(--espresso);
      font-weight: 500;
    }
    .btn-outline-coffee:hover {
      background-color: var(--espresso);
      color: #fff;
    }
    .card-soft {
      background: #fff;
      border: 1px solid var(--card-border);
      border-radius: 14px;
      box-shadow: 0 2px 8px rgba(62, 39, 35, 0.04);
    }
    .stat-icon {
      width: 46px;
      height: 46px;
      border-radius: 12px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 1.25rem;
    }
    .table thead th {
      font-size: 0.78rem;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #7A6760;
      background-color: #FCF9F5;
      border-bottom: 1px solid var(--card-border);
    }
    .badge-soft-success { background: #E6F4EA; color: #1E7E34; }
    .badge-soft-warning { background: #FEF3C7; color: #B45309; }
    .badge-soft-info    { background: #E0F2FE; color: #0369A1; }
    .badge-soft-danger  { background: #FEE2E2; color: #B91C1C; }
    .badge-soft-coffee  { background: #F3E8E2; color: #5D4037; }
    footer {
      border-top: 1px solid var(--card-border);
      color: #8C7A72;
      font-size: 0.85rem;
    }
  </style>
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark navbar-coffee sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
      <i class="bi bi-cup-hot-fill text-warning"></i>
      <span>Kopi Senja Kafe</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav ms-auto gap-1">
        <li class="nav-item">
          <a class="nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>" href="index.php">
            <i class="bi bi-speedometer2 me-1"></i>Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= in_array($current_page, ['menu.php', 'menu_form.php']) ? 'active' : '' ?>" href="menu.php">
            <i class="bi bi-cup-straw me-1"></i>Menu
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $current_page === 'kategori.php' ? 'active' : '' ?>" href="kategori.php">
            <i class="bi bi-tags me-1"></i>Kategori
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $current_page === 'pelanggan.php' ? 'active' : '' ?>" href="pelanggan.php">
            <i class="bi bi-people me-1"></i>Pelanggan
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= in_array($current_page, ['pesanan.php', 'pesanan_baru.php', 'pesanan_detail.php']) ? 'active' : '' ?>" href="pesanan.php">
            <i class="bi bi-receipt me-1"></i>Pesanan
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $current_page === 'laporan.php' ? 'active' : '' ?>" href="laporan.php">
            <i class="bi bi-bar-chart-line me-1"></i>Laporan
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<main class="container py-4 flex-grow-1">
<?php if ($flash): ?>
  <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
    <?= e($flash['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
