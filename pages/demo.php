
<?php
require_once __DIR__ . '/../config/database.php';

$samples = $pdo->query("
    SELECT id, sample_code
    FROM mango_samples
    ORDER BY sample_code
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
        <h2>Demo Deteksi Mangga</h2>
        <p>Analisis kondisi mangga menggunakan kamera dan sensor gas IoT.</p>
    </div>
</section>

<section class="panel">
    <form id="demoForm" class="stack-form">

        <label>
            Kode sampel
            <select name="sample_id" required>
                <option value="">Pilih sampel mangga</option>

                <?php foreach ($samples as $sample): ?>
                    <option value="<?= (int)$sample['id'] ?>">
                        <?= e($sample['sample_code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Foto mangga
            <input
                type="file"
                name="image"
                accept=".jpg,.jpeg,.png,.webp"
                id="demoImage"
                required
            >
        </label>

        <div id="imagePreview"></div>

        <button type="submit" class="btn btn-primary" id="analyzeButton">
            Analisis Mangga
        </button>

    </form>
</section>

<section class="panel" id="demoLoading" hidden>
    <p>Sedang membaca sensor dan menjalankan model YOLO...</p>
</section>

<section id="demoError" class="alert alert-danger" hidden></section>

<section class="panel" id="demoResult" hidden>

    <div class="page-heading">
        <div>
            <h3>Hasil Analisis</h3>
            <p id="resultSample"></p>
        </div>
    </div>

    <div class="content-grid">

        <div>
            <h3>Foto Mangga</h3>
            <img
                id="resultImage"
                src=""
                alt="Foto mangga yang dianalisis"
                style="width:100%;max-height:280px;object-fit:contain;border-radius:12px;"
            >
        </div>

        <div>
            <h3>Hasil YOLO</h3>
            <div class="panel">
                <h2 id="yoloLabel"></h2>
                <p id="yoloConfidence"></p>
            </div>

            <h3>Data Sensor Terbaru</h3>
            <div class="content-grid">
                <div class="panel">
                    <p>MQ-2</p>
                    <h2 id="mq2Value"></h2>
                </div>
                <div class="panel">
                    <p>MQ-135</p>
                    <h2 id="mq135Value"></h2>
                </div>
            </div>
            <p class="hint" id="sensorTime"></p>
        </div>

    </div>

    <div class="panel">
        <h3>Keputusan Fusion</h3>

        <h1 id="fusionLabel"></h1>

        <p id="fusionConfidence"></p>

        <div id="fusionStatus" class="alert alert-warning"></div>

        <h3>Probabilitas Setiap Kelas</h3>
        <div id="classScores"></div>
    </div>

</section>

<script>
const demoForm = document.getElementById('demoForm');
const demoImage = document.getElementById('demoImage');
const preview = document.getElementById('imagePreview');
const button = document.getElementById('analyzeButton');

const loading = document.getElementById('demoLoading');
const result = document.getElementById('demoResult');
const errorBox = document.getElementById('demoError');

const labelNames = {
    unripe: 'Mentah',
    semi_ripe: 'Setengah Matang',
    ripe: 'Matang',
    rotten: 'Busuk'
};

demoImage.addEventListener('change', function () {
    preview.innerHTML = '';

    const file = this.files[0];

    if (!file) return;

    if (file.size > 5 * 1024 * 1024) {
        this.value = '';
        preview.textContent = 'Ukuran foto maksimal 5 MB.';
        return;
    }

    const image = document.createElement('img');
    image.src = URL.createObjectURL(file);
    image.style.width = '100%';
    image.style.maxHeight = '250px';
    image.style.objectFit = 'contain';
    image.style.borderRadius = '12px';

    preview.appendChild(image);
});

demoForm.addEventListener('submit', async function (event) {
    event.preventDefault();

    result.hidden = true;
    errorBox.hidden = true;
    loading.hidden = false;
    button.disabled = true;
    button.textContent = 'Sedang menganalisis...';

    try {
        const formData = new FormData(demoForm);

        const response = await fetch('api/demo-detect.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Analisis gagal.');
        }

        document.getElementById('resultSample').textContent =
            'Kode sampel: ' + data.sample_code;

        document.getElementById('resultImage').src =
            data.image_path;

        document.getElementById('yoloLabel').textContent =
            labelNames[data.yolo.label] || data.yolo.label;

        document.getElementById('yoloConfidence').textContent =
            'Confidence: ' +
            (data.yolo.confidence * 100).toFixed(2) + '%';

        document.getElementById('mq2Value').textContent =
            data.sensor.mq2;

        document.getElementById('mq135Value').textContent =
            data.sensor.mq135;

        document.getElementById('sensorTime').textContent =
            'Waktu pembacaan: ' + data.sensor.recorded_at +
            ' (' + data.sensor.age_seconds + ' detik sebelumnya)';

        document.getElementById('fusionLabel').textContent =
            labelNames[data.fusion.label] || data.fusion.label;

        document.getElementById('fusionConfidence').textContent =
            'Skor keputusan: ' +
            (data.fusion.confidence * 100).toFixed(2) + '%';

        document.getElementById('fusionStatus').textContent =
            data.fusion.message;

        const scoreContainer = document.getElementById('classScores');
        scoreContainer.innerHTML = '';

        Object.entries(data.fusion.scores).forEach(([key, value]) => {
            const row = document.createElement('div');
            row.style.marginBottom = '12px';

            const name = document.createElement('p');
            name.textContent = labelNames[key] || key;

            const bar = document.createElement('progress');
            bar.max = 1;
            bar.value = value;
            bar.style.width = '100%';

            const percentage = document.createElement('small');
            percentage.textContent = (value * 100).toFixed(2) + '%';

            row.append(name, bar, percentage);
            scoreContainer.appendChild(row);
        });

        result.hidden = false;

    } catch (error) {
        errorBox.textContent = error.message;
        errorBox.hidden = false;

    } finally {
        loading.hidden = true;
        button.disabled = false;
        button.textContent = 'Analisis Mangga';
    }
});
</script>
