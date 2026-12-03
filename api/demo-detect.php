
<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/fusion.php';

require_login();

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, [
        'success' => false,
        'message' => 'Method tidak diizinkan.'
    ]);
}

$sampleId = filter_input(INPUT_POST, 'sample_id', FILTER_VALIDATE_INT);

if (!$sampleId || empty($_FILES['image'])) {
    respond(400, [
        'success' => false,
        'message' => 'Pilih sampel dan foto terlebih dahulu.'
    ]);
}

$file = $_FILES['image'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    respond(400, [
        'success' => false,
        'message' => 'Upload foto gagal.'
    ]);
}

if ($file['size'] > MAX_UPLOAD_BYTES) {
    respond(413, [
        'success' => false,
        'message' => 'Ukuran foto maksimal 5 MB.'
    ]);
}

// Periksa sampel
$stmt = $pdo->prepare("
    SELECT id, sample_code
    FROM mango_samples
    WHERE id = ?
");

$stmt->execute([$sampleId]);
$sample = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sample) {
    respond(404, [
        'success' => false,
        'message' => 'Sampel tidak ditemukan.'
    ]);
}

// Ambil sensor terbaru sekaligus hitung usia data menggunakan MySQL
$stmt = $pdo->prepare("
    SELECT
        id,
        mq2,
        mq135,
        recorded_at,
        TIMESTAMPDIFF(SECOND, recorded_at, NOW()) AS age_seconds
    FROM sensor_readings
    WHERE sample_id = ?
    ORDER BY recorded_at DESC, id DESC
    LIMIT 1
");

$stmt->execute([$sampleId]);
$sensor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sensor) {
    respond(404, [
        'success' => false,
        'message' => 'Belum ada data sensor untuk sampel ini.'
    ]);
}

// Validasi usia data sensor
$sensorAge = (int) $sensor['age_seconds'];

if ($sensorAge < 0 || $sensorAge > SENSOR_MAX_AGE) {
    respond(409, [
        'success' => false,
        'message' => 'Data sensor sudah terlalu lama. Tunggu pembacaan sensor terbaru.',
        'sensor_time' => $sensor['recorded_at'],
        'sensor_age_seconds' => $sensorAge,
        'max_age_seconds' => SENSOR_MAX_AGE
    ]);
}

// Validasi format foto
$allowed = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
];

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

if (!isset($allowed[$mime])) {
    respond(415, [
        'success' => false,
        'message' => 'Format foto tidak didukung.'
    ]);
}

// Siapkan folder upload
if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
    respond(500, [
        'success' => false,
        'message' => 'Folder upload gagal dibuat.'
    ]);
}

// Simpan foto
$name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
$destination = UPLOAD_DIR . '/' . $name;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    respond(500, [
        'success' => false,
        'message' => 'Gagal menyimpan foto.'
    ]);
}

$relative = 'uploads/mango/' . $name;

try {

    // Simpan informasi foto
    $stmt = $pdo->prepare("
        INSERT INTO mango_images (sample_id, image_path)
        VALUES (?, ?)
    ");

    $stmt->execute([$sampleId, $relative]);

    $imageId = (int) $pdo->lastInsertId();

    // Kirim foto ke layanan Flask YOLO
    $curl = curl_init('http://127.0.0.1:5000/predict');

    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'image' => new CURLFile(
                $destination,
                $mime,
                $name
            )
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60
    ]);

    $response = curl_exec($curl);
    $curlError = curl_error($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    curl_close($curl);

    if ($response === false || $httpCode !== 200) {
        respond(502, [
            'success' => false,
            'message' => 'Layanan YOLO gagal memproses foto.',
            'detail' => $curlError
        ]);
    }

    $yolo = json_decode($response, true);

    $validLabels = [
        'unripe',
        'semi_ripe',
        'ripe',
        'rotten'
    ];

    if (
        !is_array($yolo) ||
        !isset($yolo['predicted_label'], $yolo['confidence']) ||
        !in_array($yolo['predicted_label'], $validLabels, true)
    ) {
        respond(502, [
            'success' => false,
            'message' => 'Respons prediksi YOLO tidak valid.'
        ]);
    }

    $probabilities = $yolo['probabilities'] ?? [];

    foreach ($validLabels as $class) {
        if (
            !isset($probabilities[$class]) ||
            !is_numeric($probabilities[$class])
        ) {
            respond(502, [
                'success' => false,
                'message' => 'Probabilitas YOLO tidak lengkap.'
            ]);
        }
    }

    // Hitung keputusan fusion YOLO + sensor
    $fusion = calculateFusion(
        $probabilities,
        (float) $sensor['mq2'],
        (float) $sensor['mq135']
    );

    // Simpan hasil YOLO
    $stmt = $pdo->prepare("
        INSERT INTO predictions (
            sample_id,
            image_id,
            model_type,
            predicted_label,
            confidence,
            probabilities
        )
        VALUES (?, ?, 'yolo', ?, ?, ?)
    ");

    $stmt->execute([
        $sampleId,
        $imageId,
        $yolo['predicted_label'],
        $yolo['confidence'],
        json_encode($probabilities)
    ]);

    // Simpan ID prediksi YOLO untuk fusion_dataset
    $yoloPredictionId = (int) $pdo->lastInsertId();

    // Simpan hasil fusion
    $stmt = $pdo->prepare("
        INSERT INTO predictions (
            sample_id,
            image_id,
            model_type,
            predicted_label,
            confidence,
            probabilities
        )
        VALUES (?, ?, 'fusion', ?, ?, ?)
    ");

    $stmt->execute([
        $sampleId,
        $imageId,
        $fusion['label'],
        $fusion['confidence'],
        json_encode($fusion['scores'])
    ]);

    // Ambil label aktual sampel
    $stmt = $pdo->prepare("
        SELECT actual_label
        FROM mango_samples
        WHERE id = ?
    ");

    $stmt->execute([$sampleId]);
    $actualLabel = $stmt->fetchColumn();

    // Simpan fitur untuk dataset evaluasi fusion
    $stmt = $pdo->prepare("
        INSERT INTO fusion_dataset (
            sample_id,
            image_id,
            prediction_id,
            yolo_unripe,
            yolo_semi_ripe,
            yolo_ripe,
            yolo_rotten,
            mq2_mean,
            mq135_mean,
            actual_label
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            prediction_id = VALUES(prediction_id),
            yolo_unripe = VALUES(yolo_unripe),
            yolo_semi_ripe = VALUES(yolo_semi_ripe),
            yolo_ripe = VALUES(yolo_ripe),
            yolo_rotten = VALUES(yolo_rotten),
            mq2_mean = VALUES(mq2_mean),
            mq135_mean = VALUES(mq135_mean),
            actual_label = VALUES(actual_label)
    ");

    $stmt->execute([
        $sampleId,
        $imageId,
        $yoloPredictionId,
        $probabilities['unripe'],
        $probabilities['semi_ripe'],
        $probabilities['ripe'],
        $probabilities['rotten'],
        $sensor['mq2'],
        $sensor['mq135'],
        $actualLabel ?: null
    ]);

    // Kirim hasil ke halaman demo
    respond(200, [
        'success' => true,
        'message' => 'Analisis mangga berhasil.',
        'sample_code' => $sample['sample_code'],

        // Path relatif dari index.php
        'image_path' => $relative,

        'sensor' => [
            'mq2' => (float) $sensor['mq2'],
            'mq135' => (float) $sensor['mq135'],
            'recorded_at' => $sensor['recorded_at'],
            'age_seconds' => $sensorAge
        ],

        'yolo' => [
            'label' => $yolo['predicted_label'],
            'confidence' => (float) $yolo['confidence'],
            'probabilities' => $probabilities
        ],

        'fusion' => $fusion
    ]);

} catch (Throwable $e) {

    respond(500, [
        'success' => false,
        'message' => 'Terjadi kesalahan saat proses analisis.',
        'detail' => $e->getMessage()
    ]);
}
