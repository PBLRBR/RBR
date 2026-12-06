<?php
require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../helpers/rate_limit.php';
require_once __DIR__ . '/../../helpers/phone.php';
csrfStartSession();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method harus POST.']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Format data tidak valid.']);
        exit;
    }
    // Kompatibel dengan klien lama yang mengirim field email.
    $identityRaw = $input['identifier'] ?? $input['email'] ?? null;
    $password = $input['password'] ?? null;
    if (!is_string($identityRaw) || !is_string($password)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email/nomor HP dan password wajib diisi.']);
        exit;
    }
    $identity = strtolower(trim($identityRaw));
    $isEmail = strlen($identity) <= 150 && filter_var($identity, FILTER_VALIDATE_EMAIL);
    $phone = strlen($identity) <= 150 ? normalizeIndonesianMobile($identity) : null;
    if ((!$isEmail && $phone === null) || $password === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email/nomor HP atau password tidak valid.']);
        exit;
    }
    $pdo = require __DIR__ . '/../../config/database.php';
    if (!simartRateLimitConsume($pdo, 'login_ip', simartClientIp(), 30, 900)) {
        http_response_code(429);
        header('Retry-After: 900');
        echo json_encode(['success' => false, 'message' => 'Terlalu banyak percobaan login. Coba lagi nanti.']);
        exit;
    }
    // Cocokkan format lama 62/+62 juga; tolak identitas ambigu.
    $stmt = $pdo->prepare($isEmail
        ? 'SELECT id_user, nama, email, password, role FROM users WHERE lower(email) = :identity LIMIT 2'
        : 'SELECT id_user, nama, email, password, role FROM users WHERE no_hp IN (:local, :international, :plus) LIMIT 2');
    $stmt->execute($isEmail ? ['identity' => $identity] : [
        'local' => $phone, 'international' => '62' . substr($phone, 1), 'plus' => '+62' . substr($phone, 1)
    ]);
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $user = count($matches) === 1 ? $matches[0] : null;
    // Akun yang sama memakai bucket yang sama untuk login email maupun nomor HP.
    $accountKey = $user ? strtolower(trim($user['email'])) : ($isEmail ? $identity : $phone);
    if (!simartRateLimitConsume($pdo, 'login_account', $accountKey, 10, 900)) {
        http_response_code(429);
        header('Retry-After: 900');
        echo json_encode(['success' => false, 'message' => 'Terlalu banyak percobaan login. Coba lagi nanti.']);
        exit;
    }

    if (!$user || !password_verify($password, (string)$user['password'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Email/nomor HP atau password salah.']);
        exit;
    }

    session_regenerate_id(true);
    unset($_SESSION['session_expired'], $_SESSION['csrf_token']);
    $_SESSION['auth_password_fingerprint'] = hash('sha256', (string) $user['password']);
    $_SESSION['login_at'] = $_SESSION['last_activity_at'] = time();
    $_SESSION['user'] = [
        'id_user' => $user['id_user'],
        'nama' => $user['nama'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
    echo json_encode(['success' => true, 'message' => 'Login berhasil.', 'data' => $_SESSION['user']]);
} catch (Throwable $e) {
    error_log('SIMART login error [' . get_class($e) . ']: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan pada server.']);
}
