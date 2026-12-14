<?php
require_once 'config.php';
$page_title = 'Pesanan Baru';

$pelanggans = $conn->query("SELECT id_pelanggan, kode_pelanggan, nama_pelanggan FROM pelanggan ORDER BY nama_pelanggan ASC");
$pegawais   = $conn->query("SELECT id_pegawai, nama_pegawai, jabatan FROM pegawai ORDER BY nama_pegawai ASC");
$menus_res  = $conn->query("SELECT id_menu, kode_menu, nama_menu, harga, stok_harian FROM menu WHERE status_menu = 'Tersedia' ORDER BY nama_menu ASC");
$menu_list  = [];
while ($m = $menus_res->fetch_assoc()) {
    $menu_list[] = $m;
}

$next_num = (int)$conn->query("SELECT COUNT(*) AS c FROM pesanan")->fetch_assoc()['c'] + 1;
$default_nota = 'KS-' . date('Ym') . '-' . str_pad((string)$next_num, 3, '0', STR_PAD_LEFT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no_nota = trim($_POST['no_nota'] ?? $default_nota);
    $id_plg  = (int)($_POST['id_pelanggan'] ?? 0);
    $id_pgw  = (int)($_POST['id_pegawai'] ?? 0);
    $tipe    = $_POST['tipe_pesanan'] ?? 'Dine In';
    $meja    = trim($_POST['no_meja'] ?? '') ?: null;
    $metode  = $_POST['metode_bayar'] ?? 'QRIS';
    $status  = $_POST['status_pesanan'] ?? 'Menunggu';
    $catatan = trim($_POST['catatan'] ?? '') ?: null;
    $menu_ids = $_POST['id_menu'] ?? [];
    $qtys     = $_POST['jumlah'] ?? [];

    $conn->begin_transaction();
    try {
        $now = date('Y-m-d H:i:s');
        $stmt = $conn->prepare("INSERT INTO pesanan (no_nota, waktu_pesan, id_pelanggan, id_pegawai, tipe_pesanan, no_meja, metode_bayar, status_pesanan, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssiisssss', $no_nota, $now, $id_plg, $id_pgw, $tipe, $meja, $metode, $status, $catatan);
        $stmt->execute();
        $id_pesanan = $conn->insert_id;

        $stmt_harga = $conn->prepare("SELECT harga FROM menu WHERE id_menu = ?");
        $stmt_det   = $conn->prepare("INSERT INTO detail_pesanan (id_pesanan, id_menu, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt_stok  = $conn->prepare("UPDATE menu SET stok_harian = GREATEST(stok_harian - ?, 0) WHERE id_menu = ?");

        $item_count = 0;
        for ($i = 0; $i < count($menu_ids); $i++) {
            $mid = (int)$menu_ids[$i];
            $qty = (int)($qtys[$i] ?? 0);
            if ($mid <= 0 || $qty <= 0) continue;

            $stmt_harga->bind_param('i', $mid);
            $stmt_harga->execute();
            $h_row = $stmt_harga->get_result()->fetch_assoc();
            if (!$h_row) continue;

            $harga = (float)$h_row['harga'];
            $sub   = $harga * $qty;
            $stmt_det->bind_param('iiidd', $id_pesanan, $mid, $qty, $harga, $sub);
            $stmt_det->execute();

            $stmt_stok->bind_param('ii', $qty, $mid);
            $stmt_stok->execute();
            $item_count++;
        }

        if ($item_count === 0) {
            throw new Exception('Minimal pilih 1 item menu.');
        }

        $conn->commit();
        set_flash('success', "Pesanan $no_nota berhasil dicatat.");
        header("Location: pesanan_detail.php?id=$id_pesanan");
        exit;
    } catch (Throwable $ex) {
        $conn->rollback();
        set_flash('danger', 'Gagal mencatat pesanan: ' . $ex->getMessage());
    }
}

include 'header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h2 class="fw-bold mb-1">Catat Pesanan Baru</h2>
    <p class="text-muted mb-0">Input transaksi multi-menu dengan perhitungan subtotal dan pemotongan stok otomatis.</p>
  </div>
  <a href="pesanan.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<form method="post">
  <div class="row g-4">
    <div class="col-lg-5">
      <div class="card-soft p-3">
        <h6 class="fw-bold mb-3">Informasi Nota</h6>
        <div class="mb-2">
          <label class="form-label small fw-semibold">No. Nota</label>
          <input type="text" name="no_nota" class="form-control" required value="<?= e($default_nota) ?>">
        </div>
        <div class="mb-2">
          <label class="form-label small fw-semibold">Pelanggan</label>
          <select name="id_pelanggan" class="form-select" required>
            <option value="">-- Pilih Pelanggan --</option>
            <?php while ($p = $pelanggans->fetch_assoc()): ?>
              <option value="<?= (int)$p['id_pelanggan'] ?>"><?= e($p['kode_pelanggan'] . ' - ' . $p['nama_pelanggan']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-semibold">Kasir / Pegawai</label>
          <select name="id_pegawai" class="form-select" required>
            <?php while ($pg = $pegawais->fetch_assoc()): ?>
              <option value="<?= (int)$pg['id_pegawai'] ?>"><?= e($pg['nama_pegawai'] . ' (' . $pg['jabatan'] . ')') ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="form-label small fw-semibold">Tipe Pesanan</label>
            <select name="tipe_pesanan" class="form-select">
              <option value="Dine In">Dine In</option>
              <option value="Takeaway">Takeaway</option>
              <option value="Delivery">Delivery</option>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">No. Meja (Opsional)</label>
            <input type="text" name="no_meja" class="form-control" placeholder="Meja 04">
          </div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="form-label small fw-semibold">Metode Bayar</label>
            <select name="metode_bayar" class="form-select">
              <option value="QRIS">QRIS</option>
              <option value="Tunai">Tunai</option>
              <option value="Debit">Debit</option>
              <option value="E-Wallet">E-Wallet</option>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Status Awal</label>
            <select name="status_pesanan" class="form-select">
              <option value="Menunggu">Menunggu</option>
              <option value="Diproses">Diproses</option>
              <option value="Selesai">Selesai</option>
            </select>
          </div>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-semibold">Catatan Barista</label>
          <input type="text" name="catatan" class="form-control" placeholder="Less ice, less sugar, dll.">
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card-soft p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="fw-bold mb-0">Item Menu Pesanan</h6>
          <button type="button" class="btn btn-sm btn-outline-coffee" onclick="addRow()"><i class="bi bi-plus-lg me-1"></i>Tambah Baris</button>
        </div>
        <div id="item-container">
          <div class="row g-2 mb-2 item-row">
            <div class="col-8">
              <select name="id_menu[]" class="form-select" required>
                <option value="">-- Pilih Menu --</option>
                <?php foreach ($menu_list as $m): ?>
                  <option value="<?= (int)$m['id_menu'] ?>"><?= e($m['nama_menu'] . ' - ' . rupiah($m['harga']) . ' (Stok: ' . $m['stok_harian'] . ')') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-3">
              <input type="number" name="jumlah[]" min="1" value="1" class="form-control" required>
            </div>
            <div class="col-1">
              <button type="button" class="btn btn-outline-danger w-100" onclick="removeRow(this)"><i class="bi bi-x"></i></button>
            </div>
          </div>
        </div>
        <div class="pt-3 border-top mt-3 text-end">
          <button type="submit" class="btn btn-coffee px-4"><i class="bi bi-check-circle me-1"></i>Simpan Pesanan</button>
        </div>
      </div>
    </div>
  </div>
</form>

<script>
function addRow() {
  const container = document.getElementById('item-container');
  const first = container.querySelector('.item-row');
  const clone = first.cloneNode(true);
  clone.querySelector('select').selectedIndex = 0;
  clone.querySelector('input').value = 1;
  container.appendChild(clone);
}
function removeRow(btn) {
  const rows = document.querySelectorAll('#item-container .item-row');
  if (rows.length > 1) btn.closest('.item-row').remove();
}
</script>
<?php include 'footer.php'; ?>
