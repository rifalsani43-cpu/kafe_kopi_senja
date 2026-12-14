<?php
require_once 'config.php';
$page_title = 'Laporan Penjualan';

$dari   = $_GET['dari'] ?? '2026-11-01';
$sampai = $_GET['sampai'] ?? '2026-12-31';
$status = $_GET['status'] ?? 'Selesai';

$where = "DATE(p.waktu_pesan) BETWEEN ? AND ?";
$params = [$dari, $sampai];
$types  = 'ss';

if ($status !== 'Semua') {
    $where .= " AND p.status_pesanan = ?";
    $params[] = $status;
    $types .= 's';
}

// Ringkasan agregasi
$stmt = $conn->prepare("
    SELECT COUNT(DISTINCT p.id_pesanan) AS total_nota,
           COALESCE(SUM(dp.jumlah), 0) AS total_item,
           COALESCE(SUM(dp.subtotal), 0) AS total_omzet,
           COALESCE(ROUND(AVG(dp.subtotal), 0), 0) AS avg_item
    FROM pesanan p
    JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan
    WHERE $where
");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$ringkas = $stmt->get_result()->fetch_assoc();

// Rekap metode bayar
$stmt_m = $conn->prepare("
    SELECT p.metode_bayar, COUNT(DISTINCT p.id_pesanan) AS jml_nota, SUM(dp.subtotal) AS total_omzet
    FROM pesanan p
    JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan
    WHERE $where
    GROUP BY p.metode_bayar
    ORDER BY total_omzet DESC
");
$stmt_m->bind_param($types, ...$params);
$stmt_m->execute();
$rekap_metode = $stmt_m->get_result();

// Pelanggan loyal (HAVING >= 90000)
$stmt_l = $conn->prepare("
    SELECT pl.kode_pelanggan, pl.nama_pelanggan,
           COUNT(DISTINCT p.id_pesanan) AS jml_kunjungan,
           SUM(dp.subtotal) AS total_belanja
    FROM pelanggan pl
    JOIN pesanan p ON pl.id_pelanggan = p.id_pelanggan
    JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan
    WHERE $where
    GROUP BY pl.id_pelanggan, pl.kode_pelanggan, pl.nama_pelanggan
    HAVING SUM(dp.subtotal) >= 90000
    ORDER BY total_belanja DESC
");
$stmt_l->bind_param($types, ...$params);
$stmt_l->execute();
$loyal = $stmt_l->get_result();

include 'header.php';
?>
<div class="mb-3">
  <h2 class="fw-bold mb-1">Laporan Penjualan &amp; Agregasi</h2>
  <p class="text-muted mb-0">Analisis omzet kafe berdasarkan rentang tanggal, metode pembayaran, dan pelanggan loyal.</p>
</div>

<div class="card-soft p-3 mb-4">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label small text-muted mb-1">Dari Tanggal</label>
      <input type="date" name="dari" class="form-control" value="<?= e($dari) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted mb-1">Sampai Tanggal</label>
      <input type="date" name="sampai" class="form-control" value="<?= e($sampai) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted mb-1">Status Pesanan</label>
      <select name="status" class="form-select">
        <?php foreach (['Selesai','Diproses','Menunggu','Semua'] as $st): ?>
          <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-coffee flex-grow-1"><i class="bi bi-filter me-1"></i>Tampilkan</button>
      <a href="laporan.php" class="btn btn-outline-secondary">Reset</a>
    </div>
  </form>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="card-soft p-3">
      <div class="small text-muted">Total Nota</div>
      <div class="fs-4 fw-bold"><?= (int)$ringkas['total_nota'] ?> Nota</div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card-soft p-3">
      <div class="small text-muted">Total Item Terjual</div>
      <div class="fs-4 fw-bold"><?= (int)$ringkas['total_item'] ?> Porsi</div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card-soft p-3">
      <div class="small text-muted">Total Omzet</div>
      <div class="fs-4 fw-bold text-success"><?= rupiah($ringkas['total_omzet']) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card-soft p-3">
      <div class="small text-muted">Rata-rata Subtotal Item</div>
      <div class="fs-4 fw-bold" style="color:var(--caramel);"><?= rupiah($ringkas['avg_item']) ?></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="card-soft p-3 h-100">
      <h6 class="fw-bold mb-3">Rekap per Metode Pembayaran</h6>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>Metode</th>
              <th class="text-center">Nota</th>
              <th class="text-end">Total Pendapatan</th>
            </tr>
          </thead>
          <tbody>
          <?php while ($rm = $rekap_metode->fetch_assoc()): ?>
            <tr>
              <td class="fw-semibold"><?= e($rm['metode_bayar']) ?></td>
              <td class="text-center"><?= (int)$rm['jml_nota'] ?></td>
              <td class="text-end fw-semibold"><?= rupiah($rm['total_omzet']) ?></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card-soft p-3 h-100">
      <h6 class="fw-bold mb-3">Pelanggan Loyal (Belanja &ge; Rp 90.000)</h6>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Nama Pelanggan</th>
              <th class="text-center">Kunjungan</th>
              <th class="text-end">Total Belanja</th>
            </tr>
          </thead>
          <tbody>
          <?php if ($loyal->num_rows === 0): ?>
            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada pelanggan yang memenuhi ambang belanja.</td></tr>
          <?php endif; ?>
          <?php while ($ly = $loyal->fetch_assoc()): ?>
            <tr>
              <td class="fw-semibold"><?= e($ly['kode_pelanggan']) ?></td>
              <td><?= e($ly['nama_pelanggan']) ?></td>
              <td class="text-center"><?= (int)$ly['jml_kunjungan'] ?>x</td>
              <td class="text-end fw-semibold text-success"><?= rupiah($ly['total_belanja']) ?></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
