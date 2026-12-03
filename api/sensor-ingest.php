<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

const SENSOR_API_TOKEN = 'CHANGE_THIS_TO_A_LONG_RANDOM_SECRET';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['success'=>false,'message'=>'Method not allowed'], 405);
$headers = function_exists('getallheaders') ? getallheaders() : [];
$auth = $headers['Authorization'] ?? $headers['authorization'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
if (!hash_equals('Bearer ' . SENSOR_API_TOKEN, $auth)) json_response(['success'=>false,'message'=>'Unauthorized'], 401);

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) json_response(['success'=>false,'message'=>'Invalid JSON'], 400);
$required = ['device_id','sample_id','mq2_1','mq2_2','mq135'];
foreach ($required as $key) {
    if (!array_key_exists($key, $data)) json_response(['success'=>false,'message'=>"Field {$key} is required"], 422);
}
foreach (['mq2_1','mq2_2','mq135'] as $key) {
    if ($data[$key] !== null && (!is_int($data[$key]) || $data[$key] < 0 || $data[$key] > 4095)) {
        json_response(['success'=>false,'message'=>"Invalid {$key} value"], 422);
    }
}
$sql = "INSERT INTO sensor_readings (sample_id, device_id, mq2_1, mq2_2, mq135)
        SELECT s.id, d.id, :mq2_1, :mq2_2, :mq135
        FROM mango_samples s
        JOIN devices d ON d.device_id = :device_id
        WHERE s.sample_code = :sample_code";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':mq2_1'=>$data['mq2_1'], ':mq2_2'=>$data['mq2_2'], ':mq135'=>$data['mq135'],
    ':device_id'=>$data['device_id'], ':sample_code'=>$data['sample_id']
]);
if ($stmt->rowCount() !== 1) json_response(['success'=>false,'message'=>'Device or sample code not found'], 404);
json_response(['success'=>true,'message'=>'Sensor data saved']);
