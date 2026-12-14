<?php
/**
 * Tampilan baca-saja satu rekam medis (dipakai dokter & pasien).
 * Pemanggil bertanggung jawab memeriksa hak akses SEBELUM memanggil fungsi ini.
 */
function render_rekam_medis(mysqli $conn, int $rmId): bool {
    $stmt = $conn->prepare("
        SELECT rm.*, p.tanggal_kunjungan, p.nomor_antrean, p.keluhan_awal,
               ps.nama_lengkap AS nama_pasien, ps.nomor_rm, ps.tanggal_lahir, ps.jenis_kelamin,
               d.nama_lengkap AS nama_dokter, d.spesialisasi
        FROM rekam_medis rm
        JOIN pendaftaran p ON p.id = rm.pendaftaran_id
        JOIN pasien ps ON ps.id = p.pasien_id
        JOIN dokter d ON d.id = rm.dokter_id
        WHERE rm.id = ?
    ");
    $stmt->bind_param("i", $rmId);
    $stmt->execute();
    $rm = $stmt->get_result()->fetch_assoc();
    if (!$rm) return false;

    $dx = $conn->prepare("
        SELECT dd.diagnosis_utama, dd.catatan_diagnosis, c.kode, c.deskripsi
        FROM detail_diagnosis dd JOIN icd10_codes c ON c.id = dd.icd10_code_id
        WHERE dd.rekam_medis_id = ? ORDER BY dd.diagnosis_utama DESC, dd.urutan ASC
    ");
    $dx->bind_param("i", $rmId);
    $dx->execute();
    $diagnosis = $dx->get_result();

    $rs = $conn->prepare("
        SELECT r.id, r.status, r.catatan FROM resep r WHERE r.rekam_medis_id = ? LIMIT 1
    ");
    $rs->bind_param("i", $rmId);
    $rs->execute();
    $resep = $rs->get_result()->fetch_assoc();
    $itemResep = null;
    if ($resep) {
        $it = $conn->prepare("
            SELECT o.nama_obat, o.satuan, dr.jumlah, dr.aturan_pakai
            FROM detail_resep dr JOIN obat o ON o.id = dr.obat_id WHERE dr.resep_id = ?
        ");
        $it->bind_param("i", $resep['id']);
        $it->execute();
        $itemResep = $it->get_result();
    }

    $umur = $rm['tanggal_lahir'] ? (new DateTime($rm['tanggal_lahir']))->diff(new DateTime())->y . ' th' : '-';
    $jk = $rm['jenis_kelamin'] === 'L' ? 'Laki-laki' : ($rm['jenis_kelamin'] === 'P' ? 'Perempuan' : '-');
    $v = fn($x, $suffix = '') => ($x === null || $x === '') ? '-' : e($x) . $suffix;
    ?>
    <div class="dashboard-card">
        <h3>Kunjungan <?= e(tgl_id($rm['tanggal_kunjungan'])) ?> - Antrean #<?= (int)$rm['nomor_antrean'] ?>
            <?= $rm['status'] === 'final' ? badge('Final', 'selesai') : badge('Draft', 'menunggu') ?></h3>
        <p style="margin-top:10px;font-size:13px;line-height:1.7;">
            <strong><?= e($rm['nama_pasien']) ?></strong> (<?= e($rm['nomor_rm']) ?>) &middot; <?= e($jk) ?> &middot; <?= e($umur) ?><br>
            Dokter: <?= e($rm['nama_dokter']) ?> (<?= e($rm['spesialisasi']) ?>)
        </p>

        <div class="form-grid" style="margin-top:14px;font-size:13px;">
            <div>Tekanan darah: <strong><?= $v($rm['tekanan_darah'], ' mmHg') ?></strong></div>
            <div>Suhu: <strong><?= $v($rm['suhu_celsius'], ' &deg;C') ?></strong></div>
            <div>Nadi: <strong><?= $v($rm['denyut_nadi'], ' x/mnt') ?></strong></div>
            <div>Napas: <strong><?= $v($rm['frekuensi_napas'], ' x/mnt') ?></strong></div>
            <div>Berat badan: <strong><?= $v($rm['berat_badan_kg'], ' kg') ?></strong></div>
            <div>Tinggi badan: <strong><?= $v($rm['tinggi_badan_cm'], ' cm') ?></strong></div>
        </div>

        <h4 style="margin:18px 0 6px;">Keluhan (Subjektif)</h4>
        <p style="font-size:13px;white-space:pre-line;"><?= e($rm['keluhan_subjektif'] ?: '-') ?></p>
        <h4 style="margin:14px 0 6px;">Pemeriksaan (Objektif)</h4>
        <p style="font-size:13px;white-space:pre-line;"><?= e($rm['pemeriksaan_objektif'] ?: '-') ?></p>
        <h4 style="margin:14px 0 6px;">Rencana Tindakan</h4>
        <p style="font-size:13px;white-space:pre-line;"><?= e($rm['rencana_tindakan'] ?: '-') ?></p>
        <?php if (!empty($rm['catatan_tambahan'])): ?>
            <h4 style="margin:14px 0 6px;">Catatan Tambahan</h4>
            <p style="font-size:13px;white-space:pre-line;"><?= e($rm['catatan_tambahan']) ?></p>
        <?php endif; ?>

        <h4 style="margin:14px 0 6px;">Diagnosis (ICD-10)</h4>
        <?php if ($diagnosis->num_rows): ?>
            <ul style="font-size:13px;margin-left:18px;">
            <?php while ($d = $diagnosis->fetch_assoc()): ?>
                <li><strong><?= e($d['kode']) ?></strong> - <?= e($d['deskripsi']) ?>
                    <?= $d['diagnosis_utama'] ? '<em>(utama)</em>' : '' ?>
                    <?= $d['catatan_diagnosis'] ? ' &mdash; ' . e($d['catatan_diagnosis']) : '' ?></li>
            <?php endwhile; ?>
            </ul>
        <?php else: ?><p style="font-size:13px;">-</p><?php endif; ?>

        <h4 style="margin:14px 0 6px;">Resep <?= $resep ? badge_resep($resep['status']) : '' ?></h4>
        <?php if ($resep && $itemResep && $itemResep->num_rows): ?>
            <div class="table-wrapper"><table class="dashboard-table">
                <thead><tr><th>Obat</th><th>Jumlah</th><th>Aturan Pakai</th></tr></thead>
                <tbody>
                <?php while ($i = $itemResep->fetch_assoc()): ?>
                    <tr><td><?= e($i['nama_obat']) ?></td>
                        <td><?= e(rtrim(rtrim(number_format((float)$i['jumlah'], 2, '.', ''), '0'), '.')) ?> <?= e($i['satuan']) ?></td>
                        <td><?= e($i['aturan_pakai']) ?></td></tr>
                <?php endwhile; ?>
                </tbody></table></div>
            <?php if (!empty($resep['catatan'])): ?>
                <p style="font-size:13px;margin-top:6px;">Catatan: <?= e($resep['catatan']) ?></p>
            <?php endif; ?>
        <?php else: ?><p style="font-size:13px;">Tidak ada resep.</p><?php endif; ?>
    </div>
    <?php
    return true;
}
