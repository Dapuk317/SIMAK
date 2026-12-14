<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<div class="dashboard-card"><form method="POST"><?= csrf_field() ?>
    <div class="form-grid">
        <div class="field"><label>Kode layanan *</label><input name="kode_layanan" maxlength="30" required value="<?= e($l['kode_layanan']) ?>"></div>
        <div class="field"><label>Nama layanan *</label><input name="nama_layanan" maxlength="150" required value="<?= e($l['nama_layanan']) ?>"></div>
        <div class="field"><label>Tarif (Rp) *</label><input name="tarif" inputmode="decimal" required value="<?= e($l['tarif']) ?>"></div>
        <div class="field"><label>Status</label><select name="aktif">
            <option value="1" <?= $l['aktif'] ? 'selected' : '' ?>>Aktif</option><option value="0" <?= !$l['aktif'] ? 'selected' : '' ?>>Nonaktif</option></select></div>
        <div class="field full"><label>Deskripsi</label><textarea name="deskripsi" rows="2"><?= e($l['deskripsi']) ?></textarea></div>
    </div>
    <div style="margin-top:16px;display:flex;gap:10px;"><button class="btn">Simpan</button><a class="btn btn-secondary" href="index.php">Batal</a></div>
</form></div>
