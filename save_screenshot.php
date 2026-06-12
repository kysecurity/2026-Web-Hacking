<?php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo '{"ok":false}'; exit; }
$data = json_decode(file_get_contents('php://input'), true);
$name = preg_replace('/[^a-z0-9_\-]/', '_', strtolower($data['name'] ?? 'screenshot'));
$imgData = preg_replace('/^data:image\/\w+;base64,/', '', $data['image'] ?? '');
$imgBin = base64_decode($imgData);
if (!$imgBin) { echo '{"ok":false,"msg":"no image"}'; exit; }
$dir = 'C:\\Users\\user\\Desktop\\screenshots\\';
if (!is_dir($dir)) mkdir($dir, 0777, true);
$path = $dir . $name . '.png';
file_put_contents($path, $imgBin);
echo json_encode(['ok' => true, 'path' => $path, 'size' => strlen($imgBin)]);
