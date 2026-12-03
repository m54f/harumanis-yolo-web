<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('../index.php?page=samples');
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$label = $_POST['actual_label'] ?? '';
$notes = trim($_POST['notes'] ?? '');
$valid = ['', 'unripe','semi_ripe','ripe','rotten'];
if (!$id || !in_array($label,$valid,true)) { http_response_code(400); exit('Input tidak valid.'); }
$stmt = $pdo->prepare("UPDATE mango_samples SET actual_label=?, notes=? WHERE id=?");
$stmt->execute([$label === '' ? null : $label, $notes, $id]);
redirect('../index.php?page=sample-detail&id=' . $id);
