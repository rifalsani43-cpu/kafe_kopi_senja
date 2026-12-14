<?php
require_once 'config.php';
$page_title = 'Daftar Menu';

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    try {
        $stmt = $conn->prepare("DELETE FROM menu WHERE id_menu = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        set_flash('success', 'Data menu berhasil dihapus.');
    } catch (mysqli_sql_exception $ex) {
        set_flash('danger', 'Menu tidak dapat dihapus karena sudah tercatat pada detail pesanan.');
    }
    header('Location: menu.php');
    exit;
}

$q = trim($_GET['q'] ?? '');
$kat = (int)($_GET['kategori'] ?? 0);

$sql = "SELECT m.*, k.nama_kategori
        FROM menu m
        JOIN kategori_menu k ON m.id_kategori = k.id_kategori
        WHERE 1=1";
$params = [];
$types = '';

if ($q !== '') {
    $sql .= " AND (m.kode_menu LIKE ? OR m.nama_menu LIKE ?)";
    $like = "%$q%";
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}
if ($kat > 0) {
    $sql .= " AND m.id_kategori = ?";
    $params[] = $kat;
    $types .= 'i';
}
$sql .= " ORDER BY m.kode_menu ASC";

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$menus = $stmt->get_result();
$kategoris = $conn->query("SELECT id_kategori, nama_kategori FROM kategori_menu ORDER BY nama_kategori ASC");

include 'header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <div>
    <h2 class="fw-bold mb-1">Katalog Menu Kafe</h2>
    <p class="text-muted mb-0">Kelola daftar minuman kopi, non-kopi, pastry, dan makanan beserta stok harian.</p>
  </div>
  <a href="menu_form.php" class="btn btn-coffee"><i class="bi bi-plus-circle me-1"></i>Tambah Menu</a>
</div>

<div class="card-soft p-3 mb-3">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-md-5">
      <label class="form-label small text-muted mb-1">Cari Kode / Nama Menu</label>
      <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Contoh: MNU-001 atau Matcha...">
    </div>
    <div class="col-md-4">
      <label class="form-label small text-muted mb-1">Filter Kategori</label>
      <select name="kategori" class="form-select">
        <option value="0">Semua Kategori</option>
        <?php while ($k = $kategoris->fetch_assoc()): ?>
          <option value="<?= (int)$k['id_kategori'] ?>" <?= $kat === (int)$k['id_kategori'] ? 'selected' : '' ?>>
            <?= e($k['nama_kategori']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-coffee flex-grow-1"><i class="bi bi-search me-1"></i>Filter</button>
      <a href="menu.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i></a>
    </div>
  </form>
</div>

<div class="card-soft p-3">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama Menu</th>
          <th>Kategori</th>
          <th class="text-end">Harga</th>
          <th class="text-center">Stok Harian</th>
          <th>Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($menus->num_rows === 0): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada menu yang sesuai filter.</td></tr>
      <?php endif; ?>
      <?php while ($m = $menus->fetch_assoc()): ?>
        <tr>
          <td class="fw-semibold"><?= e($m['kode_menu']) ?></td>
          <td><?= e($m['nama_menu']) ?></td>
          <td><span class="badge badge-soft-coffee"><?= e($m['nama_kategori']) ?></span></td>
          <td class="text-end fw-semibold"><?= rupiah($m['harga']) ?></td>
          <td class="text-center">
            <span class="badge <?= (int)$m['stok_harian'] <= 15 ? 'badge-soft-danger' : 'badge-soft-info' ?>">
              <?= (int)$m['stok_harian'] ?>
            </span>
          </td>
          <td>
            <span class="badge <?= $m['status_menu'] === 'Tersedia' ? 'badge-soft-success' : 'badge-soft-danger' ?>">
              <?= e($m['status_menu']) ?>
            </span>
          </td>
          <td class="text-end">
            <a href="menu_form.php?id=<?= (int)$m['id_menu'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
            <a href="menu.php?hapus=<?= (int)$m['id_menu'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus menu ini?')"><i class="bi bi-trash"></i></a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include 'footer.php'; ?>
