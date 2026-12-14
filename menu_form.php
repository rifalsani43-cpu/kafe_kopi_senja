<?php
require_once 'config.php';
$id = (int)($_GET['id'] ?? 0);
$is_edit = $id > 0;
$page_title = $is_edit ? 'Edit Menu' : 'Tambah Menu';

$data = [
    'kode_menu' => '',
    'nama_menu' => '',
    'id_kategori' => '',
    'harga' => '',
    'stok_harian' => 20,
    'status_menu' => 'Tersedia',
];

if ($is_edit) {
    $stmt = $conn->prepare("SELECT * FROM menu WHERE id_menu = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    if (!$res) {
        set_flash('danger', 'Data menu tidak ditemukan.');
        header('Location: menu.php');
        exit;
    }
    $data = $res;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode   = trim($_POST['kode_menu'] ?? '');
    $nama   = trim($_POST['nama_menu'] ?? '');
    $id_kat = (int)($_POST['id_kategori'] ?? 0);
    $harga  = (float)($_POST['harga'] ?? 0);
    $stok   = (int)($_POST['stok_harian'] ?? 0);
    $status = $_POST['status_menu'] === 'Habis' ? 'Habis' : 'Tersedia';

    try {
        if ($is_edit) {
            $stmt = $conn->prepare("UPDATE menu SET kode_menu=?, nama_menu=?, id_kategori=?, harga=?, stok_harian=?, status_menu=? WHERE id_menu=?");
            $stmt->bind_param('ssidis' . 'i', $kode, $nama, $id_kat, $harga, $stok, $status, $id);
            $stmt->execute();
            set_flash('success', 'Data menu berhasil diperbarui.');
        } else {
            $stmt = $conn->prepare("INSERT INTO menu (kode_menu, nama_menu, id_kategori, harga, stok_harian, status_menu) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssidis', $kode, $nama, $id_kat, $harga, $stok, $status);
            $stmt->execute();
            set_flash('success', 'Menu baru berhasil ditambahkan.');
        }
        header('Location: menu.php');
        exit;
    } catch (mysqli_sql_exception $ex) {
        set_flash('danger', 'Gagal menyimpan menu: ' . $ex->getMessage());
    }
}

$kategoris = $conn->query("SELECT id_kategori, nama_kategori FROM kategori_menu ORDER BY nama_kategori ASC");
include 'header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="fw-bold mb-0"><?= e($page_title) ?></h2>
  <a href="menu.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<div class="card-soft p-4" style="max-width:720px;">
  <form method="post" class="row g-3">
    <div class="col-md-4">
      <label class="form-label fw-semibold">Kode Menu</label>
      <input type="text" name="kode_menu" class="form-control" required value="<?= e($data['kode_menu']) ?>" placeholder="MNU-013">
    </div>
    <div class="col-md-8">
      <label class="form-label fw-semibold">Nama Menu</label>
      <input type="text" name="nama_menu" class="form-control" required value="<?= e($data['nama_menu']) ?>" placeholder="Contoh: Aren Oat Latte">
    </div>
    <div class="col-md-6">
      <label class="form-label fw-semibold">Kategori</label>
      <select name="id_kategori" class="form-select" required>
        <option value="">-- Pilih Kategori --</option>
        <?php while ($k = $kategoris->fetch_assoc()): ?>
          <option value="<?= (int)$k['id_kategori'] ?>" <?= (int)$data['id_kategori'] === (int)$k['id_kategori'] ? 'selected' : '' ?>>
            <?= e($k['nama_kategori']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label fw-semibold">Harga (Rp)</label>
      <input type="number" name="harga" min="0" step="500" class="form-control" required value="<?= e($data['harga']) ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label fw-semibold">Stok Harian</label>
      <input type="number" name="stok_harian" min="0" class="form-control" required value="<?= e($data['stok_harian']) ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label fw-semibold">Status Menu</label>
      <select name="status_menu" class="form-select">
        <option value="Tersedia" <?= $data['status_menu'] === 'Tersedia' ? 'selected' : '' ?>>Tersedia</option>
        <option value="Habis" <?= $data['status_menu'] === 'Habis' ? 'selected' : '' ?>>Habis</option>
      </select>
    </div>
    <div class="col-12 pt-2">
      <button type="submit" class="btn btn-coffee"><i class="bi bi-save me-1"></i>Simpan Data</button>
    </div>
  </form>
</div>
<?php include 'footer.php'; ?>
