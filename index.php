<?php
require_once 'config.php';
$page_title = 'Dashboard';

// Ringkasan omzet selesai
$q_omzet = $conn->query("
    SELECT COUNT(DISTINCT p.id_pesanan) AS total_nota,
           COALESCE(SUM(dp.subtotal), 0) AS total_omzet,
           COALESCE(SUM(dp.jumlah), 0) AS total_item
    FROM pesanan p
    JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan
    WHERE p.status_pesanan = 'Selesai'
")->fetch_assoc();

// Pesanan aktif (Menunggu / Diproses)
$q_aktif = $conn->query("
    SELECT SUM(status_pesanan = 'Menunggu') AS menunggu,
           SUM(status_pesanan = 'Diproses') AS diproses
    FROM pesanan
")->fetch_assoc();
$aktif_total = (int)$q_aktif['menunggu'] + (int)$q_aktif['diproses'];

// Jumlah menu & kategori
$total_menu = (int)$conn->query("SELECT COUNT(*) AS c FROM menu")->fetch_assoc()['c'];
$total_kat  = (int)$conn->query("SELECT COUNT(*) AS c FROM kategori_menu")->fetch_assoc()['c'];
$total_plg  = (int)$conn->query("SELECT COUNT(*) AS c FROM pelanggan")->fetch_assoc()['c'];

// Stok menipis (<= 15)
$stok_menipis = $conn->query("
    SELECT m.kode_menu, m.nama_menu, k.nama_kategori, m.stok_harian
    FROM menu m
    JOIN kategori_menu k ON m.id_kategori = k.id_kategori
    WHERE m.stok_harian <= 15
    ORDER BY m.stok_harian ASC
    LIMIT 5
");
$jml_stok_tipis = (int)$conn->query("SELECT COUNT(*) AS c FROM menu WHERE stok_harian <= 15")->fetch_assoc()['c'];

// Pesanan terbaru
$pesanan_terbaru = $conn->query("
    SELECT p.id_pesanan, p.no_nota, p.waktu_pesan, pl.nama_pelanggan,
           p.tipe_pesanan, p.metode_bayar, p.status_pesanan,
           COALESCE(SUM(dp.subtotal), 0) AS total_bayar
    FROM pesanan p
    JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
    LEFT JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan
    GROUP BY p.id_pesanan
    ORDER BY p.waktu_pesan DESC
    LIMIT 6
");

include 'header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h2 class="fw-bold mb-1">Dashboard Kopi Senja Kafe</h2>
    <p class="text-muted mb-0">Ringkasan operasional kasir, antrean barista, stok menu harian, dan omzet kafe.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="pesanan_baru.php" class="btn btn-coffee"><i class="bi bi-plus-circle me-1"></i>Pesanan Baru</a>
    <a href="laporan.php" class="btn btn-outline-coffee"><i class="bi bi-bar-chart-line me-1"></i>Lihat Laporan</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-6 col-xl-3">
    <div class="card-soft p-3 h-100 d-flex justify-content-between flex-row align-items-center">
      <div>
        <div class="text-muted small">Omzet Selesai</div>
        <div class="fs-4 fw-bold text-success"><?= rupiah($q_omzet['total_omzet']) ?></div>
        <div class="small text-muted"><?= (int)$q_omzet['total_nota'] ?> nota &middot; <?= (int)$q_omzet['total_item'] ?> item terjual</div>
      </div>
      <div class="stat-icon badge-soft-success"><i class="bi bi-cash-stack"></i></div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card-soft p-3 h-100 d-flex justify-content-between flex-row align-items-center">
      <div>
        <div class="text-muted small">Antrean Barista</div>
        <div class="fs-4 fw-bold text-warning"><?= $aktif_total ?> Pesanan</div>
        <div class="small text-muted"><?= (int)$q_aktif['menunggu'] ?> menunggu &middot; <?= (int)$q_aktif['diproses'] ?> diproses</div>
      </div>
      <div class="stat-icon badge-soft-warning"><i class="bi bi-cup-hot"></i></div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card-soft p-3 h-100 d-flex justify-content-between flex-row align-items-center">
      <div>
        <div class="text-muted small">Katalog &amp; Member</div>
        <div class="fs-4 fw-bold" style="color:var(--espresso);"><?= $total_menu ?> Menu</div>
        <div class="small text-muted"><?= $total_kat ?> kategori &middot; <?= $total_plg ?> pelanggan</div>
      </div>
      <div class="stat-icon badge-soft-coffee"><i class="bi bi-journal-text"></i></div>
    </div>
  </div>
  <div class="col-md-6 col-xl-3">
    <div class="card-soft p-3 h-100 d-flex justify-content-between flex-row align-items-center">
      <div>
        <div class="text-muted small">Stok Harian Menipis (&le; 15)</div>
        <div class="fs-4 fw-bold text-danger"><?= $jml_stok_tipis ?> Menu</div>
        <div class="small text-muted">Perlu persiapan bahan ulang</div>
      </div>
      <div class="stat-icon badge-soft-danger"><i class="bi bi-exclamation-triangle"></i></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card-soft p-3 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-warning"></i>Pesanan Terbaru</h6>
        <a href="pesanan.php" class="btn btn-sm btn-outline-secondary">Semua Pesanan</a>
      </div>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>No. Nota</th>
              <th>Pelanggan</th>
              <th>Tipe</th>
              <th>Metode</th>
              <th class="text-end">Total</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
          <?php while ($row = $pesanan_terbaru->fetch_assoc()):
            $badge = match ($row['status_pesanan']) {
                'Selesai'    => 'badge-soft-success',
                'Diproses'   => 'badge-soft-warning',
                'Menunggu'   => 'badge-soft-info',
                default      => 'badge-soft-danger',
            };
          ?>
            <tr>
              <td>
                <a href="pesanan_detail.php?id=<?= (int)$row['id_pesanan'] ?>" class="fw-semibold text-decoration-none" style="color:var(--espresso);">
                  <?= e($row['no_nota']) ?>
                </a>
                <div class="small text-muted"><?= date('d/m/Y H:i', strtotime($row['waktu_pesan'])) ?></div>
              </td>
              <td><?= e($row['nama_pelanggan']) ?></td>
              <td><span class="badge badge-soft-coffee"><?= e($row['tipe_pesanan']) ?></span></td>
              <td><?= e($row['metode_bayar']) ?></td>
              <td class="text-end fw-semibold"><?= rupiah($row['total_bayar']) ?></td>
              <td><span class="badge <?= $badge ?>"><?= e($row['status_pesanan']) ?></span></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card-soft p-3 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-box-seam me-2 text-danger"></i>Peringatan Stok Harian</h6>
        <a href="menu.php" class="btn btn-sm btn-outline-danger">Kelola</a>
      </div>
      <div class="list-group list-group-flush">
        <?php while ($s = $stok_menipis->fetch_assoc()): ?>
          <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
            <div>
              <div class="fw-semibold"><?= e($s['nama_menu']) ?></div>
              <div class="small text-muted"><?= e($s['kode_menu']) ?> &middot; <?= e($s['nama_kategori']) ?></div>
            </div>
            <span class="badge bg-danger rounded-pill"><?= (int)$s['stok_harian'] ?> porsi</span>
          </div>
        <?php endwhile; ?>
      </div>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
