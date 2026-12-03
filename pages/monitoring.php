<?php
require_once __DIR__ . '/../config/database.php';
$rows = $pdo->query("
    SELECT sr.id, ms.sample_code, d.device_id, sr.mq2, sr.mq135, sr.recorded_at
    FROM sensor_readings sr
    JOIN mango_samples ms ON ms.id = sr.sample_id
    JOIN devices d ON d.id = sr.device_id
    ORDER BY sr.recorded_at DESC, sr.id DESC LIMIT 100
")->fetchAll();
?>
<section class="page-heading"><div><h2>Monitoring sensor</h2><p>Riwayat pembacaan MQ-2 dan MQ-135 yang tersimpan di MySQL.</p></div><button class="btn btn-light" onclick="location.reload()">↻ Muat ulang</button></section>
<div class="stats-grid compact">
    <article class="stat-card"><span>Status perangkat</span><strong class="text-green">Database</strong><small>Status koneksi berdasarkan data tersimpan</small></article>
    <article class="stat-card"><span>Jumlah data ditampilkan</span><strong><?= count($rows) ?></strong><small>Maksimal 100 rekaman terbaru</small></article>
</div>
<section class="panel">
    <div class="panel-heading"><div><h3>Riwayat sensor</h3><p>Nilai ADC, bukan konsentrasi ppm yang sudah dikalibrasi.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Kode Sampel</th><th>Perangkat</th><th>MQ-2</th><th>MQ-135</th></tr></thead><tbody>
    <?php foreach ($rows as $row): ?><tr><td><?= e($row['recorded_at']) ?></td><td><b><?= e($row['sample_code']) ?></b></td><td><?= e($row['device_id']) ?></td><td><?= e($row['mq2'] ?? '—') ?></td><td><?= e($row['mq135'] ?? '—') ?></td></tr><?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="empty-cell">Belum ada data sensor.</td></tr><?php endif; ?>
    </tbody></table></div>
</section>
