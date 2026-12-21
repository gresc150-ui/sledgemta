<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

$SESSION_LIFETIME = 600;

if (empty($_SESSION['accountId']) || empty($_SESSION['username'])) {
    echo json_encode(['ok' => false, 'expired' => true]);
    exit;
}

$_SESSION['last_activity'] = time();

echo json_encode([
    'ok' => true,
    'remaining' => $SESSION_LIFETIME,
]);

