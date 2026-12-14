<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/invoice_view.php";

require_role('pasien');

$ps = current_pasien($conn);
$pid = (int)($ps['id'] ?? 0);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$stmt = $conn->prepare("SELECT pb.id FROM pembayaran pb JOIN pendaftaran p ON p.id = pb.pendaftaran_id
                        WHERE pb.id = ? AND p.pasien_id = ?");
$stmt->bind_param("ii", $id, $pid);
$stmt->execute();
if (!$id || !$stmt->get_result()->num_rows) { http_response_code(404); exit("Data tidak ditemukan."); }

$pageTitle = 'Rincian Pembayaran';
$pageSubtitle = 'Pembayaran dilakukan di kasir klinik';
require "../../includes/layout_start.php";
render_invoice($conn, $id);
?>
<p style="margin-top:14px;"><a class="btn btn-secondary" href="index.php">Kembali</a></p>
<?php require "../../includes/layout_end.php"; ?>
