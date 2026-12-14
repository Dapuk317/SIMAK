<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/invoice_view.php";

require_role('kasir');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$pageTitle = 'Struk Pembayaran';
$pageSubtitle = 'Cetak dengan Ctrl+P';
require "../../includes/layout_start.php";
render_flash();
if (!$id || !render_invoice($conn, $id)) echo '<div class="alert alert-error">Struk tidak ditemukan.</div>';
?>
<p style="margin-top:14px;display:flex;gap:10px;" class="no-print">
    <button class="btn" onclick="window.print()">Cetak</button>
    <a class="btn btn-secondary" href="index.php">Kembali</a>
</p>
<style>@media print { .sidebar, .topbar, .no-print, .alert { display:none !important; } .main { margin:0 !important; } }</style>
<?php require "../../includes/layout_end.php"; ?>
