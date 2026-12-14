<?php /** Butuh: $j (nilai), $dokterList, $edit, $error */ ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<div class="dashboard-card"><form method="POST"><?= csrf_field() ?>
    <div class="form-grid">
        <div class="field"><label>Dokter *</label><select name="dokter_id" required <?= $edit ? 'disabled' : '' ?>>
            <option value="">-- Pilih --</option>
            <?php foreach ($dokterList as $d): ?><option value="<?= (int)$d['id'] ?>" <?= (int)$j['dokter_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['nama_lengkap']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Hari *</label><select name="hari" required>
            <?php foreach (NAMA_HARI as $n => $h): ?><option value="<?= $n ?>" <?= (int)$j['hari'] === $n ? 'selected' : '' ?>><?= e($h) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Jam mulai *</label><input type="time" name="jam_mulai" required value="<?= e(substr((string)$j['jam_mulai'], 0, 5)) ?>"></div>
        <div class="field"><label>Jam selesai *</label><input type="time" name="jam_selesai" required value="<?= e(substr((string)$j['jam_selesai'], 0, 5)) ?>"></div>
        <div class="field"><label>Kuota pasien *</label><input type="number" min="1" max="500" name="kuota_pasien" required value="<?= e($j['kuota_pasien']) ?>"></div>
        <div class="field"><label>Status</label><select name="aktif">
            <option value="1" <?= $j['aktif'] ? 'selected' : '' ?>>Aktif</option><option value="0" <?= !$j['aktif'] ? 'selected' : '' ?>>Nonaktif</option></select></div>
    </div>
    <div style="margin-top:16px;display:flex;gap:10px;"><button class="btn">Simpan</button><a class="btn btn-secondary" href="index.php">Batal</a></div>
</form></div>
