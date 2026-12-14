<?php
/** Partial form obat. Butuh: $o (array nilai), $edit (bool), $error. */
?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan">
    <div class="form-grid">
        <div class="field"><label>Kode obat *</label><input name="kode_obat" maxlength="30" required value="<?= e($o['kode_obat']) ?>"></div>
        <div class="field"><label>Nama obat *</label><input name="nama_obat" maxlength="150" required value="<?= e($o['nama_obat']) ?>"></div>
        <div class="field"><label>Bentuk sediaan</label><input name="bentuk_sediaan" maxlength="60" value="<?= e($o['bentuk_sediaan']) ?>"></div>
        <div class="field"><label>Satuan *</label><input name="satuan" maxlength="30" required value="<?= e($o['satuan']) ?>"></div>
        <div class="field"><label>Harga jual (Rp) *</label><input name="harga_jual" inputmode="decimal" required value="<?= e($o['harga_jual']) ?>"></div>
        <div class="field"><label>Stok minimum *</label><input name="stok_minimum" inputmode="decimal" required value="<?= e($o['stok_minimum']) ?>"></div>
        <?php if (!$edit): ?>
        <div class="field"><label>Stok awal *</label><input name="stok" inputmode="decimal" required value="<?= e($o['stok']) ?>"></div>
        <?php endif; ?>
        <div class="field"><label>Tanggal kedaluwarsa</label><input type="date" name="tanggal_kedaluwarsa" value="<?= e($o['tanggal_kedaluwarsa']) ?>"></div>
        <?php if ($edit): ?>
        <div class="field"><label>Status</label>
            <select name="aktif"><option value="1" <?= $o['aktif'] ? 'selected' : '' ?>>Aktif</option>
                <option value="0" <?= !$o['aktif'] ? 'selected' : '' ?>>Nonaktif</option></select></div>
        <?php endif; ?>
    </div>
    <div style="margin-top:16px;display:flex;gap:10px;">
        <button class="btn">Simpan</button><a class="btn btn-secondary" href="index.php">Kembali</a>
    </div>
</form>
