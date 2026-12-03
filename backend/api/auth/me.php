<?php
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method harus GET.']);
    exit;
}
$user = $_SESSION['user'] ?? null;
$remaining = null;

if ($user !== null) {
    $now = time();
    $expiresAt = simartSessionExpiresAt(
        (int) ($_SESSION['login_at'] ?? $now),
        (int) ($_SESSION['last_activity_at'] ?? $now),
        (string) ($user['role'] ?? '')
    );

    $remaining = max(0, $expiresAt - $now);
}

echo json_encode([
    'success' => true,
    'data' => $user,
    'session_remaining_seconds' => $remaining,
]);
