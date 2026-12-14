<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('resepsionis');

$hariNama = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
             5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

$jadwal = $conn->query("
    SELECT d.nama_lengkap, d.spesialisasi,
           j.hari, j.jam_mulai, j.jam_selesai, j.kuota_pasien
    FROM jadwal_dokter j
    JOIN dokter d ON d.id = j.dokter_id
    WHERE j.aktif = 1 AND d.aktif = 1
    ORDER BY d.nama_lengkap, j.hari, j.jam_mulai
");

$pageTitle    = 'Jadwal Dokter';
$pageSubtitle = 'Jadwal praktik dokter yang aktif';
require "../../includes/layout_start.php";
?>

<div class="dashboard-card">
    <div class="table-wrapper">
        <table class="dashboard-table">
            <thead>
                <tr>
                    <th>Dokter</th>
                    <th>Spesialisasi</th>
                    <th>Hari</th>
                    <th>Jam Praktik</th>
                    <th>Kuota</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($jadwal && $jadwal->num_rows > 0): ?>
                <?php while ($r = $jadwal->fetch_assoc()): ?>
                    <tr>
                        <td><?= e($r['nama_lengkap']) ?></td>
                        <td><?= e($r['spesialisasi']) ?></td>
                        <td><?= e($hariNama[(int)$r['hari']] ?? '-') ?></td>
                        <td><?= e(substr($r['jam_mulai'], 0, 5)) ?> - <?= e(substr($r['jam_selesai'], 0, 5)) ?></td>
                        <td><?= (int)$r['kuota_pasien'] ?> pasien</td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5">Belum ada jadwal dokter. Admin perlu menambahkan jadwal.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require "../../includes/layout_end.php"; ?>
