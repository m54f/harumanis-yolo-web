<?php
require_once __DIR__ . '/../config/database.php';
$samples = $pdo->query("SELECT id, sample_code FROM mango_samples ORDER BY sample_code")->fetchAll();
?>
<section class="page-heading"><div><h2>Upload dan klasifikasi</h2><p>Unggah foto mangga dan hubungkan dengan kode sampel yang sesuai.</p></div></section>
<section class="panel upload-panel">
    <?php if (!$samples): ?><div class="alert alert-warning">Tambahkan data sampel terlebih dahulu sebelum mengunggah foto.</div><?php else: ?>
    <form action="api/upload-image.php" method="post" enctype="multipart/form-data" class="stack-form">
        <label>Kode sampel<select name="sample_id" required><option value="">Pilih sampel</option><?php foreach ($samples as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['sample_code']) ?></option><?php endforeach; ?></select></label>
        <label>Foto mangga<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" required></label>
        <p class="hint">Format JPG, PNG, atau WEBP. Maksimal 5 MB. Pastikan foto berasal dari buah yang dipilih.</p>
        <button class="btn btn-primary" type="submit">Upload foto</button>
    </form>
    <?php endif; ?>
</section>
