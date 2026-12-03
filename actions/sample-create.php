<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../index.php?page=samples');
$code = strtoupper(trim($_POST['sample_code'] ?? ''));
$label = $_POST['actual_label'] ?? '';
$notes = trim($_POST['notes'] ?? '');
$valid = ['', 'unripe','semi_ripe','ripe','rotten'];
if ($code === '' || !preg_match('/^[A-Z0-9-]{3,50}$/', $code) || !in_array($label,$valid,true)) {
    $_SESSION['flash_error'] = 'Kode sampel atau label tidak valid.';
    redirect('../index.php?page=samples');
}
$stmt = $pdo->prepare("INSERT INTO mango_samples (sample_code, actual_label, notes) VALUES (?, ?, ?)");
try { $stmt->execute([$code, $label === '' ? null : $label, $notes]); }
catch (PDOException $e) { $_SESSION['flash_error'] = 'Gagal menyimpan. Pastikan kode sampel belum digunakan.'; }
redirect('../index.php?page=samples');
