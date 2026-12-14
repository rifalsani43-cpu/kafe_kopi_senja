<?php
require_once 'config.php';
$page_title = 'Kategori Menu';

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    try {
        $stmt = $conn->prepare("DELETE FROM kategori_menu WHERE id_kategori = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        set_flash('success', 'Kategori berhasil dihapus.');
    } catch (mysqli_sql_exception $ex) {
        set_flash('danger', 'Kategori tidak dapat dihapus karena masih dipakai oleh data menu.');
    }
    header('Location: kategori.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_edit = (int)($_POST['id_kategori'] ?? 0);
    $nama = trim($_POST['nama_kategori'] ?? '');
    $desk = trim($_POST['deskripsi'] ?? '');
    try {
        if ($id_edit > 0) {
            $stmt = $conn->prepare("UPDATE kategori_menu SET nama_kategori=?, deskripsi=? WHERE id_kategori=?");
            $stmt->bind_param('ssi', $nama, $desk, $id_edit);
            $stmt->execute();
            set_flash('success', 'Kategori berhasil diperbarui.');
        } else {
            $stmt = $conn->prepare("INSERT INTO kategori_menu (nama_kategori, deskripsi) VALUES (?, ?)");
            $stmt->bind_param('ss', $nama, $desk);
            $stmt->execute();
            set_flash('success', 'Kategori baru berhasil ditambahkan.');
        }
    } catch (mysqli_sql_exception $ex) {
        set_flash('danger', 'Gagal menyimpan kategori: ' . $ex->getMessage());
    }
    header('Location: kategori.php');
    exit;
}

$edit_row = null;
if (isset($_GET['edit'])) {
    $ide = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM kategori_menu WHERE id_kategori = ?");
    $stmt->bind_param('i', $ide);
    $stmt->execute();
    $edit_row = $stmt->get_result()->fetch_assoc();
}

$rows = $conn->query("
    SELECT k.*, COUNT(m.id_menu) AS jumlah_menu
    FROM kategori_menu k
    LEFT JOIN menu m ON k.id_kategori = m.id_kategori
    GROUP BY k.id_kategori
    ORDER BY k.id_kategori ASC
");

include 'header.php';
?>
<div class="mb-3">
  <h2 class="fw-bold mb-1">Kategori Menu</h2>
  <p class="text-muted mb-0">Pengelompokan katalog minuman dan makanan Kopi Senja Kafe.</p>
</div>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-soft p-3">
      <h6 class="fw-bold mb-3"><?= $edit_row ? 'Edit Kategori' : 'Tambah Kategori Baru' ?></h6>
      <form method="post">
        <input type="hidden" name="id_kategori" value="<?= (int)($edit_row['id_kategori'] ?? 0) ?>">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Kategori</label>
          <input type="text" name="nama_kategori" class="form-control" required value="<?= e($edit_row['nama_kategori'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Deskripsi</label>
          <textarea name="deskripsi" rows="3" class="form-control"><?= e($edit_row['deskripsi'] ?? '') ?></textarea>
        </div>
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-coffee flex-grow-1"><i class="bi bi-save me-1"></i>Simpan</button>
          <?php if ($edit_row): ?>
            <a href="kategori.php" class="btn btn-outline-secondary">Batal</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-soft p-3">
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr>
              <th>#</th>
              <th>Nama Kategori</th>
              <th>Deskripsi</th>
              <th class="text-center">Menu</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
          <?php $no = 1; while ($r = $rows->fetch_assoc()): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td class="fw-semibold"><?= e($r['nama_kategori']) ?></td>
              <td class="small text-muted"><?= e($r['deskripsi']) ?></td>
              <td class="text-center"><span class="badge badge-soft-coffee"><?= (int)$r['jumlah_menu'] ?></span></td>
              <td class="text-end">
                <a href="kategori.php?edit=<?= (int)$r['id_kategori'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                <a href="kategori.php?hapus=<?= (int)$r['id_kategori'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus kategori ini?')"><i class="bi bi-trash"></i></a>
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
