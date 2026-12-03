<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_login();
$sample = trim($_GET['sample_code'] ?? '');
$sql = "SELECT sr.recorded_at, ms.sample_code, d.device_id, sr.mq2, sr.mq135
        FROM sensor_readings sr JOIN mango_samples ms ON ms.id=sr.sample_id
        JOIN devices d ON d.id=sr.device_id";
$params = [];
if ($sample !== '') { $sql .= " WHERE ms.sample_code = ?"; $params[] = $sample; }
$sql .= " ORDER BY sr.recorded_at DESC LIMIT 500";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
json_response(['success'=>true,'data'=>$stmt->fetchAll()]);
