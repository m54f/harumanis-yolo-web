<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['success'=>false,'message'=>'Method not allowed'], 405);
$data = json_decode(file_get_contents('php://input'), true);
$sampleId = filter_var($data['sample_id'] ?? null, FILTER_VALIDATE_INT);
$model = $data['model_type'] ?? '';
$label = $data['predicted_label'] ?? '';
$confidence = $data['confidence'] ?? null;
$models = ['yolo','sensor','fusion'];
$labels = ['unripe','semi_ripe','ripe','rotten'];
if (!$sampleId || !in_array($model,$models,true) || !in_array($label,$labels,true)) json_response(['success'=>false,'message'=>'Invalid prediction data'],422);
if ($confidence !== null && (!is_numeric($confidence) || $confidence < 0 || $confidence > 1)) json_response(['success'=>false,'message'=>'Confidence must be between 0 and 1'],422);
$stmt = $pdo->prepare("INSERT INTO predictions (sample_id, model_type, predicted_label, confidence) VALUES (?, ?, ?, ?)");
$stmt->execute([$sampleId,$model,$label,$confidence]);
json_response(['success'=>true,'prediction_id'=>$pdo->lastInsertId()]);
