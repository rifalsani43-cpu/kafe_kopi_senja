<?php
require_once 'config.php';
$page_title = 'Transaksi Pesanan';

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $stmt = $conn->prepare("DELETE FROM pesanan WHERE id_pesanan = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    set_flash('success', 'Data pesanan berhasil dihapus.');
    header('Location: pesanan.php');
    exit;
}

if (isset($_POST['ubah_status'])) {
    $id = (int)$_POST['id_pesanan'];
    $st = $_POST['status_pesanan'];
    if (in_array($st, ['Menunggu', 'Diproses', 'Selesai', 'Dibatalkan'], true)) {
        $stmt = $conn->prepare("UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?");
        $stmt->bind_param('si', $st, $id);
        $stmt->execute();
        set_flash('success', 'Status pesanan berhasil diperbarui menjadi ' . $st . '.');
    }
    header('Location: pesanan.php');
    exit;
}

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$tipe   = $_GET['tipe'] ?? '';

$sql = "SELECT p.*, pl.nama_pelanggan, pg.nama_pegawai,
               COALESCE(SUM(dp.subtotal), 0) AS total_bayar,
               COALESCE(SUM(dp.jumlah), 0) AS total_item
        FROM pesanan p
        JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
        JOIN pegawai pg ON p.id_pegawai = pg.id_pegawai
        LEFT JOIN detail_pesanan dp ON p.id_pesanan = dp.id_pesanan
        WHERE 1=1";
$params = [];
$types  = '';

if ($q !== '') {
    $sql .= " AND (p.no_nota LIKE ? OR pl.nama_pelanggan LIKE ? OR pg.nama_pegawai LIKE ?)";
    $like = "%$q%";
    $params = [$like, $like, $like];
    $types = 'sss';
}
if ($status !== '') {
    $sql .= " AND p.status_pesanan = ?";
    $params[] = $status;
    $types .= 's';
}
if ($tipe !== '') {
    $sql .= " AND p.tipe_pesanan = ?";
    $params[] = $tipe;
    $types .= 's';
}
$sql .= " GROUP BY p.id_pesanan ORDER BY p.waktu_pesan DESC";

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$rows = $stmt->get_result();

include 'header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <div>
    <h2 class="fw-bold mb-1">Transaksi Pesanan Kafe</h2>
    <p class="text-muted mb-0">Kelola antrean pesanan dine-in, takeaway, dan delivery beserta status penyajian.</p>
  </div>
  <a href="pesanan_baru.php" class="btn btn-coffee"><i class="bi bi-plus-circle me-1"></i>Pesanan Baru</a>
</div>

<div class="card-soft p-3 mb-3">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-4">
      <label class="form-label small text-muted mb-1">Cari No. Nota / Pelanggan / Kasir</label>
      <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="KS-202612 atau nama...">
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted mb-1">Status Pesanan</label>
      <select name="status" class="form-select">
        <option value="">Semua Status</option>
        <?php foreach (['Menunggu','Diproses','Selesai','Dibatalkan'] as $st): ?>
          <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted mb-1">Tipe Pesanan</label>
      <select name="tipe" class="form-select">
        <option value="">Semua Tipe</option>
        <?php foreach (['Dine In','Takeaway','Delivery'] as $tp): ?>
          <option value="<?= $tp ?>" <?= $tipe === $tp ? 'selected' : '' ?>><?= $tp ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-coffee flex-grow-1"><i class="bi bi-funnel"></i> Filter</button>
      <a href="pesanan.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
    </div>
  </form>
</div>

<div class="card-soft p-3">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>No. Nota</th>
          <th>Pelanggan &amp; Kasir</th>
          <th>Tipe / Meja</th>
          <th>Metode</th>
          <th class="text-end">Total</th>
          <th>Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php while ($r = $rows->fetch_assoc()):
        $badge = match ($r['status_pesanan']) {
            'Selesai'    => 'badge-soft-success',
            'Diproses'   => 'badge-soft-warning',
            'Menunggu'   => 'badge-soft-info',
            default      => 'badge-soft-danger',
        };
      ?>
        <tr>
          <td>
            <a href="pesanan_detail.php?id=<?= (int)$r['id_pesanan'] ?>" class="fw-semibold text-decoration-none" style="color:var(--espresso);">
              <?= e($r['no_nota']) ?>
            </a>
            <div class="small text-muted"><?= date('d/m/Y H:i', strtotime($r['waktu_pesan'])) ?></div>
          </td>
          <td>
            <div class="fw-semibold"><?= e($r['nama_pelanggan']) ?></div>
            <div class="small text-muted">Kasir: <?= e($r['nama_pegawai']) ?></div>
          </td>
          <td>
            <span class="badge badge-soft-coffee"><?= e($r['tipe_pesanan']) ?></span>
            <?php if (!empty($r['no_meja'])): ?>
              <div class="small text-muted"><?= e($r['no_meja']) ?></div>
            <?php endif; ?>
          </td>
          <td><?= e($r['metode_bayar']) ?></td>
          <td class="text-end fw-semibold">
            <?= rupiah($r['total_bayar']) ?>
            <div class="small text-muted"><?= (int)$r['total_item'] ?> item</div>
          </td>
          <td><span class="badge <?= $badge ?>"><?= e($r['status_pesanan']) ?></span></td>
          <td class="text-end">
            <a href="pesanan_detail.php?id=<?= (int)$r['id_pesanan'] ?>" class="btn btn-sm btn-outline-primary" title="Detail Nota"><i class="bi bi-eye"></i></a>
            <?php if ($r['status_pesanan'] !== 'Selesai'): ?>
              <form method="post" class="d-inline">
                <input type="hidden" name="id_pesanan" value="<?= (int)$r['id_pesanan'] ?>">
                <input type="hidden" name="status_pesanan" value="Selesai">
                <button type="submit" name="ubah_status" class="btn btn-sm btn-outline-success" title="Tandai Selesai"><i class="bi bi-check2-circle"></i></button>
              </form>
            <?php endif; ?>
            <a href="pesanan.php?hapus=<?= (int)$r['id_pesanan'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus transaksi pesanan ini?')"><i class="bi bi-trash"></i></a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include 'footer.php'; ?>
