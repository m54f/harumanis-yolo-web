<?php
require_once __DIR__ . '/../config/database.php';
$counts = $pdo->query("SELECT model_type, predicted_label, COUNT(*) AS total FROM predictions GROUP BY model_type, predicted_label ORDER BY model_type")->fetchAll();
?>
<section class="page-heading"><div><h2>Analisis dan evaluasi</h2><p>Ringkasan distribusi prediksi. Metrik evaluasi membutuhkan label aktual dan data uji yang tervalidasi.</p></div></section>
<section class="panel"><div class="panel-heading"><div><h3>Distribusi hasil prediksi</h3><p>Jumlah prediksi per model dan kelas.</p></div></div>
<div class="table-wrap"><table><thead><tr><th>Model</th><th>Kelas prediksi</th><th>Jumlah</th></tr></thead><tbody>
<?php foreach ($counts as $r): ?><tr><td><?= e(strtoupper($r['model_type'])) ?></td><td><?= e(str_replace('_',' ', $r['predicted_label'])) ?></td><td><?= (int)$r['total'] ?></td></tr><?php endforeach; ?>
<?php if (!$counts): ?><tr><td colspan="3" class="empty-cell">Belum ada data prediksi untuk dianalisis.</td></tr><?php endif; ?>
</tbody></table></div></section>
<div class="alert alert-info">Jangan menyimpulkan akurasi hanya dari jumlah prediksi. Confusion matrix, precision, recall, dan F1-score harus dihitung dengan membandingkan prediksi terhadap label aktual pada data evaluasi.</div>
