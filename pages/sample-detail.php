
<?php
require_once __DIR__ . '/../config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$stmt = $pdo->prepare("
    SELECT * FROM mango_samples WHERE id = ?
");
$stmt->execute([$id ?: 0]);

$sample = $stmt->fetch();

if (!$sample) {
    echo '<div class="alert alert-danger">Sampel tidak ditemukan.</div>';
    return;
}

// Foto sampel
$images = $pdo->prepare("
    SELECT * FROM mango_images
    WHERE sample_id = ?
    ORDER BY uploaded_at DESC
");
$images->execute([$id]);
$imageRows = $images->fetchAll();

// Riwayat sensor
$readings = $pdo->prepare("
    SELECT * FROM sensor_readings
    WHERE sample_id = ?
    ORDER BY recorded_at DESC
    LIMIT 30
");
$readings->execute([$id]);
$readingRows = $readings->fetchAll();

// Riwayat prediksi
$predictions = $pdo->prepare("
    SELECT *
    FROM predictions
    WHERE sample_id = ?
    ORDER BY created_at DESC
");
$predictions->execute([$id]);
$predictionRows = $predictions->fetchAll();

$labels = [
    'unripe' => 'Mentah',
    'semi_ripe' => 'Setengah Matang',
    'ripe' => 'Matang',
    'rotten' => 'Busuk'
];

// Prediksi terbaru
$latestPrediction = $predictionRows[0] ?? null;
?>

<section class="page-heading">
    <div>
        <h2><?= e($sample['sample_code']) ?></h2>
        <p>Detail sampel, hasil klasifikasi, dan rekaman pengukuran.</p>
    </div>

    <a class="btn btn-light" href="index.php?page=samples">
        ← Kembali
    </a>
</section>

<div class="content-grid">

    <section class="panel">
        <h3>Informasi Sampel</h3>

        <form action="actions/sample-update.php"
              method="post"
              class="stack-form">

            <input type="hidden"
                   name="id"
                   value="<?= (int)$sample['id'] ?>">

            <label>
                Kode Sampel
                <input value="<?= e($sample['sample_code']) ?>" disabled>
            </label>

            <label>
                Label Aktual

                <select name="actual_label">
                    <option value="">Belum ditentukan</option>

                    <?php foreach ($labels as $key => $value): ?>
                        <option
                            value="<?= e($key) ?>"
                            <?= $sample['actual_label'] === $key ? 'selected' : '' ?>
                        >
                            <?= e($value) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Catatan
                <textarea name="notes" rows="4"><?= e($sample['notes']) ?></textarea>
            </label>

            <button class="btn btn-primary">
                Simpan Perubahan
            </button>
        </form>
    </section>

    <section class="panel">
        <h3>Hasil Klasifikasi YOLO</h3>

        <?php if ($latestPrediction): ?>

            <p class="hint">
                Prediksi terbaru:
                <?= e($latestPrediction['created_at']) ?>
            </p>

            <h2>
                <?= e(
                    $labels[$latestPrediction['predicted_label']]
                    ?? $latestPrediction['predicted_label']
                ) ?>
            </h2>

            <p>
                Model:
                <b><?= e(strtoupper($latestPrediction['model_type'])) ?></b>
            </p>

            <p>
                Confidence:
                <b>
                    <?= $latestPrediction['confidence'] !== null
                        ? e(number_format(
                            (float)$latestPrediction['confidence'] * 100,
                            2
                        )) . '%'
                        : '—'
                    ?>
                </b>
            </p>

        <?php else: ?>

            <div class="empty-state">
                Belum ada hasil klasifikasi untuk sampel ini.
            </div>

        <?php endif; ?>
    </section>

</div>

<section class="panel">
    <h3>Foto Sampel</h3>

    <?php if ($imageRows): ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama File</th>
                        <th>Waktu Upload</th>
                        <th>Foto</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($imageRows as $img): ?>
                        <tr>
                            <td><?= e(basename($img['image_path'])) ?></td>

                            <td><?= e($img['uploaded_at']) ?></td>

                            <td>
                                <a class="text-link"
                                   href="<?= e($img['image_path']) ?>"
                                   target="_blank">
                                    Lihat Foto
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>

        <div class="empty-state">
            Belum ada foto.
        </div>

    <?php endif; ?>

    <a class="text-link" href="index.php?page=upload">
        Upload Foto →
    </a>
</section>

<section class="panel">
    <h3>Riwayat Prediksi</h3>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Model</th>
                    <th>Hasil Prediksi</th>
                    <th>Confidence</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($predictionRows as $p): ?>
                    <tr>
                        <td><?= e($p['created_at']) ?></td>

                        <td><?= e(strtoupper($p['model_type'])) ?></td>

                        <td>
                            <?= e(
                                $labels[$p['predicted_label']]
                                ?? $p['predicted_label']
                            ) ?>
                        </td>

                        <td>
                            <?= $p['confidence'] !== null
                                ? e(number_format(
                                    (float)$p['confidence'] * 100,
                                    2
                                )) . '%'
                                : '—'
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$predictionRows): ?>
                    <tr>
                        <td colspan="4" class="empty-cell">
                            Belum ada riwayat prediksi.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h3>Riwayat Sensor Terbaru</h3>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>MQ-2</th>
                    <th>MQ-135</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($readingRows as $r): ?>
                    <tr>
                        <td><?= e($r['recorded_at']) ?></td>
                        <td><?= e($r['mq2']) ?></td>
                        <td><?= e($r['mq135']) ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$readingRows): ?>
                    <tr>
                        <td colspan="3" class="empty-cell">
                            Belum ada pembacaan sensor.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
