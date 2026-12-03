<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_login();
$row = $pdo->query("SELECT sr.*, ms.sample_code, d.device_id FROM sensor_readings sr JOIN mango_samples ms ON ms.id=sr.sample_id JOIN devices d ON d.id=sr.device_id ORDER BY sr.recorded_at DESC, sr.id DESC LIMIT 1")->fetch();
json_response(['success'=>true,'data'=>$row]);
