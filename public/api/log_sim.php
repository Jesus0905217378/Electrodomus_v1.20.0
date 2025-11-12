<?php
// public/api/log_sim.php
session_start();
require_once __DIR__.'/../../app/helpers.php';
require_once __DIR__.'/../../app/auth.php';
require_once __DIR__.'/../../app/db.php';

header('Content-Type: application/json; charset=utf-8');

$user = auth_user();
if (!$user) { http_response_code(401); echo json_encode(['ok'=>false,'err'=>'unauthorized']); exit; }

$sim = trim($_POST['sim'] ?? '');
$valid = ['foco','toma','bomba','3way'];
if (!in_array($sim, $valid, true)) { http_response_code(400); echo json_encode(['ok'=>false,'err'=>'invalid sim']); exit; }

$pdo = db();
$st = $pdo->prepare("INSERT INTO simulaciones_uso (user_id, sim_key, total_uses, last_used_at)
                     VALUES (?, ?, 1, NOW())
                     ON DUPLICATE KEY UPDATE total_uses = total_uses+1, last_used_at = NOW()");
$st->execute([(int)$user['id'], $sim]);

echo json_encode(['ok'=>true]);
