<?php
require_once 'config.php';
$page_title = 'Data Pelanggan';

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    try {
        $stmt = $conn->prepare("DELETE FROM pelanggan WHERE id_pelanggan = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        set_flash('success', 'Data pelanggan berhasil dihapus.');
    } catch (mysqli_sql_exception $ex) {
        set_flash('danger', 'Pelanggan tidak dapat dihapus karena memiliki riwayat pesanan.');
    }
    header('Location: pelanggan.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_edit = (int)($_POST['id_pelanggan'] ?? 0);
    $kode    = trim($_POST['kode_pelanggan'] ?? '');
    $nama    = trim($_POST['nama_pelanggan'] ?? '');
    $hp      = trim($_POST['no_hp'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $poin    = (int)($_POST['poin_member'] ?? 0);
    $tgl     = $_POST['tanggal_daftar'] ?: date('Y-m-d');

    try {
        if ($id_edit > 0) {
            $stmt = $conn->prepare("UPDATE pelanggan SET kode_pelanggan=?, nama_pelanggan=?, no_hp=?, email=?, poin_member=?, tanggal_daftar=? WHERE id_pelanggan=?");
            $stmt->bind_param('ssssisi', $kode, $nama, $hp, $email, $poin, $tgl, $id_edit);
            $stmt->execute();
            set_flash('success', 'Data pelanggan berhasil diperbarui.');
        } else {
            $stmt = $conn->prepare("INSERT INTO pelanggan (kode_pelanggan, nama_pelanggan, no_hp, email, poin_member, tanggal_daftar) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssssis', $kode, $nama, $hp, $email, $poin, $tgl);
            $stmt->execute();
            set_flash('success', 'Pelanggan baru berhasil ditambahkan.');
        }
    } catch (mysqli_sql_exception $ex) {
        set_flash('danger', 'Gagal menyimpan pelanggan: ' . $ex->getMessage());
    }
    header('Location: pelanggan.php');
    exit;
}

$edit_row = null;
if (isset($_GET['edit'])) {
    $ide = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
    $stmt->bind_param('i', $ide);
    $stmt->execute();
    $edit_row = $stmt->get_result()->fetch_assoc();
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = "%$q%";
    $stmt = $conn->prepare("SELECT * FROM pelanggan WHERE kode_pelanggan LIKE ? OR nama_pelanggan LIKE ? OR no_hp LIKE ? ORDER BY kode_pelanggan ASC");
    $stmt->bind_param('sss', $like, $like, $like);
    $stmt->execute();
    $rows = $stmt->get_result();
} else {
    $rows = $conn->query("SELECT * FROM pelanggan ORDER BY kode_pelanggan ASC");
}

include 'header.php';
?>
<div class="mb-3">
  <h2 class="fw-bold mb-1">Data Pelanggan &amp; Member</h2>
  <p class="text-muted mb-0">Kelola data pelanggan terdaftar beserta akumulasi poin member Kopi Senja.</p>
</div>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-soft p-3">
      <h6 class="fw-bold mb-3"><?= $edit_row ? 'Edit Pelanggan' : 'Tambah Pelanggan' ?></h6>
      <form method="post">
        <input type="hidden" name="id_pelanggan" value="<?= (int)($edit_row['id_pelanggan'] ?? 0) ?>">
        <div class="mb-2">
          <label class="form-label small fw-semibold">Kode Pelanggan</label>
          <input type="text" name="kode_pelanggan" class="form-control" required value="<?= e($edit_row['kode_pelanggan'] ?? '') ?>" placeholder="CST-011">
        </div>
        <div class="mb-2">
          <label class="form-label small fw-semibold">Nama Lengkap</label>
          <input type="text" name="nama_pelanggan" class="form-control" required value="<?= e($edit_row['nama_pelanggan'] ?? '') ?>">
        </div>
        <div class="mb-2">
          <label class="form-label small fw-semibold">No. HP</label>
          <input type="text" name="no_hp" class="form-control" required value="<?= e($edit_row['no_hp'] ?? '') ?>">
        </div>
        <div class="mb-2">
          <label class="form-label small fw-semibold">Email</label>
          <input type="email" name="email" class="form-control" value="<?= e($edit_row['email'] ?? '') ?>">
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small fw-semibold">Poin Member</label>
            <input type="number" name="poin_member" min="0" class="form-control" value="<?= (int)($edit_row['poin_member'] ?? 0) ?>">
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Tgl Daftar</label>
            <input type="date" name="tanggal_daftar" class="form-control" value="<?= e($edit_row['tanggal_daftar'] ?? date('Y-m-d')) ?>">
          </div>
        </div>
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-coffee flex-grow-1"><i class="bi bi-save me-1"></i>Simpan</button>
          <?php if ($edit_row): ?>
            <a href="pelanggan.php" class="btn btn-outline-secondary">Batal</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-soft p-3">
      <form method="get" class="d-flex gap-2 mb-3">
        <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari kode, nama, atau nomor HP...">
        <button class="btn btn-coffee" type="submit"><i class="bi bi-search"></i></button>
        <a href="pelanggan.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
      </form>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Nama &amp; Kontak</th>
              <th class="text-center">Poin</th>
              <th>Terdaftar</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
          <?php while ($r = $rows->fetch_assoc()): ?>
            <tr>
              <td class="fw-semibold"><?= e($r['kode_pelanggan']) ?></td>
              <td>
                <div class="fw-semibold"><?= e($r['nama_pelanggan']) ?></div>
                <div class="small text-muted"><?= e($r['no_hp']) ?> &middot; <?= e($r['email']) ?></div>
              </td>
              <td class="text-center"><span class="badge badge-soft-warning"><?= (int)$r['poin_member'] ?> pts</span></td>
              <td class="small"><?= date('d/m/Y', strtotime($r['tanggal_daftar'])) ?></td>
              <td class="text-end">
                <a href="pelanggan.php?edit=<?= (int)$r['id_pelanggan'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                <a href="pelanggan.php?hapus=<?= (int)$r['id_pelanggan'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus pelanggan ini?')"><i class="bi bi-trash"></i></a>
              </td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
