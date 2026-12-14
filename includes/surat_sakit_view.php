<?php
/**
 * Data dan tampilan surat keterangan sakit.
 * Pemanggil wajib memeriksa hak akses (dokter penerbit / pasien pemilik) sebelum menampilkan.
 */

/** Ambil satu surat lengkap dengan data pasien dan dokter, atau null bila tidak ada. */
function ambil_surat_sakit(mysqli $conn, int $id): ?array {
    $s = $conn->prepare("
        SELECT ss.*, ps.id AS pasien_id, ps.nama_lengkap AS nama_pasien, ps.nomor_rm,
               ps.tanggal_lahir, ps.jenis_kelamin, ps.alamat,
               d.nama_lengkap AS nama_dokter, d.nomor_sip
        FROM surat_sakit ss
        JOIN rekam_medis rm ON rm.id = ss.rekam_medis_id
        JOIN pendaftaran p ON p.id = rm.pendaftaran_id
        JOIN pasien ps ON ps.id = p.pasien_id
        JOIN dokter d ON d.id = ss.dokter_id
        WHERE ss.id = ?");
    $s->bind_param("i", $id);
    $s->execute();
    return $s->get_result()->fetch_assoc() ?: null;
}

function render_surat_sakit(array $s): void {
    $umur = $s['tanggal_lahir'] ? (new DateTime($s['tanggal_lahir']))->diff(new DateTime())->y . ' tahun' : '-';
    $jk   = $s['jenis_kelamin'] === 'L' ? 'Laki-laki' : ($s['jenis_kelamin'] === 'P' ? 'Perempuan' : '-');
    ?>
    <div class="dashboard-card surat-sakit">
        <div class="surat-kop">
            <h3>KLINIK SIMAK</h3>
            <small>Sistem Informasi Manajemen Klinik</small>
        </div>

        <div class="surat-judul">
            <strong>SURAT KETERANGAN SAKIT</strong><br>
            <small>Nomor: <?= e($s['nomor_surat']) ?></small>
        </div>

        <p>Yang bertanda tangan di bawah ini, dokter pemeriksa pada Klinik SIMAK, menerangkan bahwa:</p>

        <table class="surat-data">
            <tr><td>Nama</td><td>: <?= e($s['nama_pasien']) ?></td></tr>
            <tr><td>Nomor RM</td><td>: <?= e($s['nomor_rm']) ?></td></tr>
            <tr><td>Umur</td><td>: <?= e($umur) ?></td></tr>
            <tr><td>Jenis kelamin</td><td>: <?= e($jk) ?></td></tr>
            <tr><td>Alamat</td><td>: <?= e($s['alamat'] ?: '-') ?></td></tr>
        </table>

        <p>
            Berdasarkan hasil pemeriksaan, yang bersangkutan dalam keadaan sakit dan memerlukan istirahat selama
            <strong><?= (int)$s['lama_hari'] ?> hari</strong>, terhitung mulai tanggal
            <strong><?= e(tgl_id($s['tanggal_mulai'])) ?></strong> sampai dengan
            <strong><?= e(tgl_id($s['tanggal_selesai'])) ?></strong>.
        </p>

        <?php if ($s['keterangan']): ?>
            <p>Keterangan: <?= e($s['keterangan']) ?></p>
        <?php endif; ?>

        <p>Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>

        <div class="surat-ttd">
            Dikeluarkan pada <?= e(tgl_id($s['created_at'])) ?><br>
            Dokter pemeriksa,
            <div class="surat-nama"><?= e($s['nama_dokter']) ?></div>
            <?= $s['nomor_sip'] ? 'SIP: ' . e($s['nomor_sip']) : '' ?>
        </div>
    </div>

    <style>
        .surat-sakit { max-width: 760px; font-family: "Times New Roman", serif; line-height: 1.7; }
        .surat-sakit p, .surat-sakit td { font-size: 14px; }
        .surat-kop { text-align: center; border-bottom: 3px double #111; padding-bottom: 10px; margin-bottom: 20px; }
        .surat-kop h3 { margin: 0; letter-spacing: 1px; }
        .surat-judul { text-align: center; margin-bottom: 20px; }
        .surat-judul strong { text-decoration: underline; font-size: 17px; }
        .surat-data td:first-child { width: 140px; }
        .surat-ttd { width: 250px; margin: 36px 0 0 auto; text-align: center; font-size: 14px; }
        .surat-nama { margin: 64px 0 2px; font-weight: bold; text-decoration: underline; }
    </style>
    <?php
}
