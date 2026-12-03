
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

// 1. Validasi data upload
$sampleId = filter_input(
    INPUT_POST,
    'sample_id',
    FILTER_VALIDATE_INT
);

if (
    !$sampleId ||
    empty($_FILES['image']) ||
    $_FILES['image']['error'] !== UPLOAD_ERR_OK
) {
    http_response_code(400);
    exit('Data upload tidak lengkap atau file gagal diunggah.');
}

$file = $_FILES['image'];

if ($file['size'] > MAX_UPLOAD_BYTES) {
    http_response_code(413);
    exit('Ukuran file maksimal 5 MB.');
}

// 2. Validasi format gambar
$allowed = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
];

$mime = (new finfo(FILEINFO_MIME_TYPE))
    ->file($file['tmp_name']);

if (!isset($allowed[$mime])) {
    http_response_code(415);
    exit('Format file tidak didukung.');
}

// 3. Periksa sampel
$check = $pdo->prepare(
    "SELECT id FROM mango_samples WHERE id = ?"
);

$check->execute([$sampleId]);

if (!$check->fetch()) {
    http_response_code(404);
    exit('Sampel tidak ditemukan.');
}

// 4. Simpan foto
if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
    http_response_code(500);
    exit('Folder upload gagal dibuat.');
}

$name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

$destination = UPLOAD_DIR . '/' . $name;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    http_response_code(500);
    exit('Gagal menyimpan file.');
}

$relative = 'uploads/mango/' . $name;

// 5. Simpan informasi gambar ke database
$stmt = $pdo->prepare(
    "INSERT INTO mango_images (sample_id, image_path)
     VALUES (?, ?)"
);

$stmt->execute([$sampleId, $relative]);

$imageId = $pdo->lastInsertId();

// 6. Kirim gambar ke Python Flask
$pythonUrl = 'http://127.0.0.1:5000/predict';

if (!function_exists('curl_init')) {
    exit('PHP cURL belum aktif. Aktifkan extension=curl.');
}

$curl = curl_init();

$postData = [
    'image' => new CURLFile(
        $destination,
        $mime,
        $name
    )
];

curl_setopt_array($curl, [
    CURLOPT_URL => $pythonUrl,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $postData,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 120
]);

$response = curl_exec($curl);

$curlError = curl_error($curl);
$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

curl_close($curl);

// 7. Periksa respons Python
if ($response === false) {
    exit(
        'Foto berhasil disimpan, tetapi gagal menghubungi YOLO: '
        . htmlspecialchars($curlError)
    );
}

$result = json_decode($response, true);

if (
    $httpCode !== 200 ||
    !is_array($result) ||
    empty($result['success']) ||
    empty($result['result'])
) {
    $message = $result['message'] ?? 'Respons Python tidak valid.';

    exit(
        'Foto berhasil disimpan, tetapi prediksi gagal: '
        . htmlspecialchars($message)
    );
}

// 8. Ambil hasil prediksi
$prediction = $result['result'];

$label = $prediction['predicted_label'] ?? '';
$confidence = $prediction['confidence'] ?? null;

$validLabels = [
    'unripe',
    'semi_ripe',
    'ripe',
    'rotten'
];

if (
    !in_array($label, $validLabels, true) ||
    !is_numeric($confidence)
) {
    exit('Hasil prediksi YOLO tidak sesuai format.');
}

// 9. Simpan hasil prediksi ke database
$probabilities = $prediction['probabilities'] ?? [];

$save = $pdo->prepare(
    "INSERT INTO predictions
    (sample_id, image_id, model_type, predicted_label, confidence, probabilities)
    VALUES (?, ?, 'yolo', ?, ?, ?)"
);

$save->execute([
    $sampleId,
    $imageId,
    $label,
    $confidence,
    json_encode($probabilities)
]);

// 10. Kembali ke detail sampel
redirect('../index.php?page=sample-detail&id=' . $sampleId);

