<?php
require_once __DIR__ . '/config/app.php';
require_login();
$page = $_GET['page'] ?? 'dashboard';

$allowed = [
    'dashboard' => 'Dashboard',
    'monitoring' => 'Monitoring Sensor',
    'demo' => 'Demo Deteksi Mangga',
    'samples' => 'Data Sampel Mangga',
    'sample-detail' => 'Detail Sampel',
    'upload' => 'Upload dan Klasifikasi',
    'results' => 'Hasil Deteksi',
    'analysis' => 'Analisis dan Evaluasi',
    'settings' => 'Pengaturan',
];

if (!array_key_exists($page, $allowed)) {
    http_response_code(404);
    $page = 'dashboard';
}

$pageTitle = $allowed[$page];
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>
<div class="app-main">
    <?php require __DIR__ . '/includes/navbar.php'; ?>
    <main class="content">
        <?php require __DIR__ . '/pages/' . $page . '.php'; ?>
    </main>
    <?php require __DIR__ . '/includes/footer.php'; ?>
</div>
