
<?php
require_once __DIR__ . '/../config/database.php';

$rows = $pdo->query("
    SELECT
        p.*,
        ms.sample_code
    FROM predictions p
    JOIN mango_samples ms ON ms.id = p.sample_id
    ORDER BY p.created_at DESC
    LIMIT 100
")->fetchAll();

$labels = [
    'unripe' => 'Mentah',
    'semi_ripe' => 'Setengah Matang',
    'ripe' => 'Matang',
    'rotten' => 'Busuk'
];
?>

<section class="page-heading">
    <div>
        <h2>Hasil Deteksi</h2>
        <p>Riwayat hasil klasifikasi kematangan dan pembusukan mangga menggunakan YOLO.</p>
    </div>
</section>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Sampel</th>
                    <th>Model</th>
                    <th>Hasil Klasifikasi</th>
                    <th>Confidence</th>
                    <th>Detail</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= e($r['created_at']) ?></td>

                        <td>
                            <b><?= e($r['sample_code']) ?></b>
                        </td>

                        <td>
                            <?= e(strtoupper($r['model_type'])) ?>
                        </td>

                        <td>
                            <b>
                                <?= e(
                                    $labels[$r['predicted_label']]
                                    ?? $r['predicted_label']
                                ) ?>
                            </b>
                        </td>

                        <td>
                            <?= $r['confidence'] !== null
                                ? e(number_format(
                                    (float)$r['confidence'] * 100,
                                    2
                                )) . '%'
                                : '—'
                            ?>
                        </td>

                        <td>
                            <a class="text-link"
                               href="index.php?page=sample-detail&id=<?= (int)$r['sample_id'] ?>">
                                Lihat sampel
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="6" class="empty-cell">
                            Belum ada hasil prediksi.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
