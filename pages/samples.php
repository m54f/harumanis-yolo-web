<?php
require_once __DIR__ . '/../config/database.php';
$samples = $pdo->query("
    SELECT ms.*,
      (SELECT COUNT(*) FROM mango_images mi WHERE mi.sample_id = ms.id) AS image_count,
      (SELECT COUNT(*) FROM sensor_readings sr WHERE sr.sample_id = ms.id) AS reading_count
    FROM mango_samples ms ORDER BY ms.created_at DESC
")->fetchAll();
?>
<section class="page-heading"><div><h2>Data sampel mangga</h2><p>Kelola identitas dan label kondisi sebenarnya dari setiap buah.</p></div></section>
<section class="panel form-panel">
    <div class="panel-heading"><div><h3>Tambah sampel</h3><p>Gunakan kode unik untuk setiap buah, misalnya MGG-001.</p></div></div>
    <form action="actions/sample-create.php" method="post" class="inline-form">
        <label>Kode sampel<input name="sample_code" placeholder="MGG-001" required maxlength="50"></label>
        <label>Kondisi sebenarnya<select name="actual_label"><option value="">Belum ditentukan</option><option value="unripe">Mentah</option><option value="semi_ripe">Setengah matang</option><option value="ripe">Matang</option><option value="rotten">Busuk</option></select></label>
        <label class="grow">Catatan<input name="notes" placeholder="Catatan pengamatan"></label>
        <button class="btn btn-primary" type="submit">Simpan sampel</button>
    </form>
</section>
<section class="panel">
    <div class="panel-heading"><div><h3>Daftar sampel</h3><p><?= count($samples) ?> sampel terdaftar</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>Kode</th><th>Label aktual</th><th>Foto</th><th>Data sensor</th><th>Dibuat</th><th></th></tr></thead><tbody>
    <?php foreach ($samples as $s): ?><tr>
        <td><b><?= e($s['sample_code']) ?></b></td><td><?= e($s['actual_label'] ? str_replace('_',' ', $s['actual_label']) : 'Belum ditentukan') ?></td>
        <td><?= (int)$s['image_count'] ?></td><td><?= (int)$s['reading_count'] ?></td><td><?= e($s['created_at']) ?></td>
        <td><a class="text-link" href="index.php?page=sample-detail&id=<?= (int)$s['id'] ?>">Detail →</a></td>
    </tr><?php endforeach; ?>
    <?php if (!$samples): ?><tr><td colspan="6" class="empty-cell">Belum ada sampel. Tambahkan sampel pertama di atas.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
