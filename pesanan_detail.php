<?php
require_once 'config.php';
$id = (int)($_GET['id'] ?? 0);
$page_title = 'Detail Nota Pesanan';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status_pesanan'])) {
    $st = $_POST['status_pesanan'];
    if (in_array($st, ['Menunggu', 'Diproses', 'Selesai', 'Dibatalkan'], true)) {
        $stmt = $conn->prepare("UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?");
        $stmt->bind_param('si', $st, $id);
        $stmt->execute();
        set_flash('success', 'Status pesanan diperbarui menjadi ' . $st . '.');
        header("Location: pesanan_detail.php?id=$id");
        exit;
    }
}

$stmt = $conn->prepare("
    SELECT p.*, pl.kode_pelanggan, pl.nama_pelanggan, pl.no_hp, pg.nama_pegawai, pg.jabatan
    FROM pesanan p
    JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
    JOIN pegawai pg ON p.id_pegawai = pg.id_pegawai
    WHERE p.id_pesanan = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$nota = $stmt->get_result()->fetch_assoc();

if (!$nota) {
    set_flash('danger', 'Nota pesanan tidak ditemukan.');
    header('Location: pesanan.php');
    exit;
}

$stmt_d = $conn->prepare("
    SELECT dp.*, m.kode_menu, m.nama_menu, k.nama_kategori
    FROM detail_pesanan dp
    JOIN menu m ON dp.id_menu = m.id_menu
    JOIN kategori_menu k ON m.id_kategori = k.id_kategori
    WHERE dp.id_pesanan = ?
");
$stmt_d->bind_param('i', $id);
$stmt_d->execute();
$items = $stmt_d->get_result();

include 'header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h2 class="fw-bold mb-1">Detail Nota <?= e($nota['no_nota']) ?></h2>
    <p class="text-muted mb-0">Waktu transaksi: <?= date('d/m/Y H:i', strtotime($nota['waktu_pesan'])) ?></p>
  </div>
  <a href="pesanan.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-soft p-3">
      <h6 class="fw-bold mb-3">Ringkasan Pesanan</h6>
      <dl class="row small mb-3">
        <dt class="col-5 text-muted">Pelanggan</dt>
        <dd class="col-7 fw-semibold"><?= e($nota['nama_pelanggan']) ?> (<?= e($nota['kode_pelanggan']) ?>)</dd>
        <dt class="col-5 text-muted">No. HP</dt>
        <dd class="col-7"><?= e($nota['no_hp']) ?></dd>
        <dt class="col-5 text-muted">Kasir</dt>
        <dd class="col-7"><?= e($nota['nama_pegawai']) ?></dd>
        <dt class="col-5 text-muted">Tipe / Meja</dt>
        <dd class="col-7"><?= e($nota['tipe_pesanan']) ?><?= $nota['no_meja'] ? ' · ' . e($nota['no_meja']) : '' ?></dd>
        <dt class="col-5 text-muted">Metode Bayar</dt>
        <dd class="col-7"><?= e($nota['metode_bayar']) ?></dd>
        <dt class="col-5 text-muted">Catatan</dt>
        <dd class="col-7"><?= e($nota['catatan'] ?: '-') ?></dd>
      </dl>
      <form method="post" class="border-top pt-3">
        <label class="form-label small fw-semibold">Ubah Status Pesanan</label>
        <div class="input-group">
          <select name="status_pesanan" class="form-select">
            <?php foreach (['Menunggu','Diproses','Selesai','Dibatalkan'] as $st): ?>
              <option value="<?= $st ?>" <?= $nota['status_pesanan'] === $st ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-coffee">Update</button>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-soft p-3">
      <h6 class="fw-bold mb-3">Rincian Item Menu</h6>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Nama Menu</th>
              <th class="text-center">Qty</th>
              <th class="text-end">Harga Satuan</th>
              <th class="text-end">Subtotal</th>
            </tr>
          </thead>
          <tbody>
          <?php $grand = 0; while ($it = $items->fetch_assoc()): $grand += (float)$it['subtotal']; ?>
            <tr>
              <td class="small text-muted"><?= e($it['kode_menu']) ?></td>
              <td>
                <div class="fw-semibold"><?= e($it['nama_menu']) ?></div>
                <div class="small text-muted"><?= e($it['nama_kategori']) ?></div>
              </td>
              <td class="text-center"><?= (int)$it['jumlah'] ?></td>
              <td class="text-end"><?= rupiah($it['harga_satuan']) ?></td>
              <td class="text-end fw-semibold"><?= rupiah($it['subtotal']) ?></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
          <tfoot>
            <tr class="table-light">
              <th colspan="4" class="text-end">Total Tagihan</th>
              <th class="text-end fs-5" style="color:var(--espresso);"><?= rupiah($grand) ?></th>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
