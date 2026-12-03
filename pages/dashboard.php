<?php
require_once __DIR__ . '/../config/database.php';
$totalSamples = (int)$pdo->query("SELECT COUNT(*) FROM mango_samples")->fetchColumn();
$totalReadings = (int)$pdo->query("SELECT COUNT(*) FROM sensor_readings")->fetchColumn();
$classCounts = $pdo->query("SELECT actual_label, COUNT(*) AS total FROM mango_samples GROUP BY actual_label")->fetchAll();
$latest = $pdo->query("
    SELECT sr.mq2, sr.mq135, sr.recorded_at, ms.sample_code
    FROM sensor_readings sr
    JOIN mango_samples ms ON ms.id = sr.sample_id
    ORDER BY sr.recorded_at DESC, sr.id DESC LIMIT 1
")->fetch();
?>
<section class="page-heading">
    <div><h2>Ringkasan sistem</h2><p>Pantau data sensor dan sampel mangga dari satu halaman.</p></div>
    <a class="btn btn-primary" href="index.php?page=upload">+ Upload foto</a>
</section>
<div class="stats-grid">
    <article class="stat-card"><span>Total Sampel</span><strong><?= $totalSamples ?></strong><small>Buah terdaftar</small></article>
    <article class="stat-card"><span>Total Pembacaan Sensor</span><strong><?= number_format($totalReadings) ?></strong><small>Rekaman tersimpan</small></article>
    <article class="stat-card"><span>MQ-2 Terakhir</span><strong><?= e($latest['mq2'] ?? '—') ?></strong><small>Nilai ADC</small></article>
    <article class="stat-card"><span>MQ-135 Terakhir</span><strong><?= e($latest['mq135'] ?? '—') ?></strong><small>Nilai ADC</small></article>
</div>
<div class="content-grid">
    <section class="panel">
        <div class="panel-heading"><div><h3>Distribusi kondisi mangga</h3><p>Berdasarkan label kondisi sebenarnya</p></div></div>
        <canvas id="classChart" height="210"></canvas>
        <script>
        window.mangoClassData = <?= json_encode($classCounts, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
        </script>
    </section>
    <section class="panel">
        <div class="panel-heading"><div><h3>Pembacaan terakhir</h3><p>Data sensor terbaru yang masuk</p></div></div>
        <?php if ($latest): ?>
            <div class="reading-row"><span>Sample</span><b><?= e($latest['sample_code']) ?></b></div>
            <div class="reading-row"><span>MQ-2</span><b><?= e($latest['mq2']) ?> <small>ADC</small></b></div>
            <div class="reading-row"><span>MQ-135</span><b><?= e($latest['mq135']) ?> <small>ADC</small></b></div>
            <div class="reading-row"><span>Waktu</span><b><?= e($latest['recorded_at']) ?></b></div>
        <?php else: ?><div class="empty-state">Belum ada data sensor yang diterima.</div><?php endif; ?>
        <a class="text-link" href="index.php?page=monitoring">Lihat monitoring sensor →</a>
    </section>
</div>
