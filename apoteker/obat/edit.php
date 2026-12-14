<?php
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/_validasi.php";

require_role_any($allowedRoles ?? ['apoteker']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $conn->prepare("SELECT * FROM obat WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$o = $stmt->get_result()->fetch_assoc();
if (!$id || !$o) { http_response_code(404); exit("Obat tidak ditemukan."); }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'restok') {
        $tambah = angka_input($_POST['jumlah_tambah'] ?? '');
        if ($tambah === null || $tambah == 0.0) {
            flash_set('error', 'Isi jumlah penyesuaian stok (angka bukan nol).');
        } else {
            $u = $conn->prepare("UPDATE obat SET stok = stok + ? WHERE id = ? AND stok + ? >= 0");
            $u->bind_param("did", $tambah, $id, $tambah);
            $u->execute();
            if ($u->affected_rows > 0) {
                log_aktivitas($conn, 'Penyesuaian stok obat', 'obat', $id, ($tambah > 0 ? '+' : '') . $tambah . ' ' . ($_POST['alasan'] ?? ''));
                flash_set('success', 'Stok berhasil diperbarui.');
            } else {
                flash_set('error', 'Stok tidak boleh menjadi negatif.');
            }
        }
        header("Location: edit.php?id=" . $id); exit;
    }

    [$data, $error] = validasi_obat($_POST, false);
    $o = array_merge($o, $_POST);
    if (!$error) {
        $u = $conn->prepare("UPDATE obat SET kode_obat=?, nama_obat=?, bentuk_sediaan=?, satuan=?, harga_jual=?,
                             stok_minimum=?, tanggal_kedaluwarsa=?, aktif=? WHERE id=?");
        $u->bind_param("ssssddsii", $data['kode_obat'], $data['nama_obat'], $data['bentuk_sediaan'], $data['satuan'],
                       $data['harga_jual'], $data['stok_minimum'], $data['tanggal_kedaluwarsa'], $data['aktif'], $id);
        if ($u->execute()) {
            log_aktivitas($conn, 'Ubah obat', 'obat', $id, $data['nama_obat']);
            flash_set('success', 'Data obat diperbarui.');
            header("Location: index.php"); exit;
        }
        $error = $u->errno === 1062 ? 'Kode obat sudah digunakan.' : 'Gagal menyimpan perubahan.';
    }
}

$edit = true;
$fmt = fn($x) => rtrim(rtrim(number_format((float)$x, 2, ',', '.'), '0'), ',');
$pageTitle = 'Edit Obat';
$pageSubtitle = $o['nama_obat'];
require __DIR__ . "/../../includes/layout_start.php";
render_flash();
echo '<div class="dashboard-card">';
require __DIR__ . "/_form.php";
echo '</div>';
?>
<div class="dashboard-card" style="margin-top:18px;">
    <h3>Penyesuaian Stok</h3>
    <p class="hint" style="margin:6px 0 12px;">Stok saat ini: <strong><?= e($fmt($o['stok'])) ?> <?= e($o['satuan']) ?></strong>.
        Isi angka positif untuk menambah (barang masuk) atau negatif untuk mengurangi (rusak/koreksi).</p>
    <form method="POST" class="filter-bar">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="restok">
        <div class="field"><label>Jumlah (+/-)</label><input name="jumlah_tambah" inputmode="decimal" required></div>
        <div class="field"><label>Alasan</label><input name="alasan" maxlength="100" placeholder="mis. barang masuk"></div>
        <button class="btn btn-secondary">Terapkan</button>
    </form>
</div>
<?php require __DIR__ . "/../../includes/layout_end.php"; ?>
