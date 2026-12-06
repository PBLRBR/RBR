<?php
/**
 * Session dan proteksi CSRF untuk seluruh endpoint /api yang dilewati router.php.
 * Token tidak mengandalkan database dan berlaku juga bagi pengunjung tanpa akun.
 */
const SIMART_IDLE_TIMEOUT = 3600;       // Idle anggota: 1 jam
const SIMART_ADMIN_IDLE_TIMEOUT = 43200; // 12 jam tanpa aktivitas
const SIMART_ADMIN_MAX_SESSION = 86400;  // 24 jam sejak login
const SIMART_MEMBER_MAX_SESSION = 86400; // Total sesi anggota: 24 jam

function simartSessionProbe(): bool
{
    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $route = $path === '/api/index.php' ? ($_GET['route'] ?? '') : $path;
    return in_array($route, ['auth/me.php', 'auth/csrf.php', '/api/auth/me.php', '/api/auth/csrf.php'], true);
}

function simartSessionTouch(): void
{
    if (isset($_SESSION['user'])) {
        $_SESSION['last_activity_at'] = time();
    }
}

function simartSessionExpiresAt(int $started, int $last, string $role): int
{
    $idle = $role === 'admin' ? SIMART_ADMIN_IDLE_TIMEOUT : SIMART_IDLE_TIMEOUT;
    $max = $role === 'admin' ? SIMART_ADMIN_MAX_SESSION : SIMART_MEMBER_MAX_SESSION;

    return min($last + $idle, $started + $max);
}

function simartExpireSession(): void
{
    unset($_SESSION['user'], $_SESSION['login_at'], $_SESSION['last_activity_at'],
        $_SESSION['auth_password_fingerprint'], $_SESSION['csrf_token']);
    $_SESSION['session_expired'] = true;
}

// Fingerprint hanya disimpan di session server, tidak dikirim ke browser.
function simartSessionAccountMatches(PDO $pdo): bool
{
    $fingerprint = $_SESSION['auth_password_fingerprint'] ?? null;
    if (!is_string($fingerprint) || empty($_SESSION['user']['id_user'])) return false;

    $stmt = $pdo->prepare('SELECT password, role FROM users WHERE id_user = :id');
    $stmt->execute(['id' => $_SESSION['user']['id_user']]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($account)
        && hash_equals($fingerprint, hash('sha256', (string) $account['password']))
        && $account['role'] === ($_SESSION['user']['role'] ?? null);
}

function simartSessionCheck(): void
{
    if (!isset($_SESSION['user']))
        return;

    $now = time();
    // Sesi lama mendapat timestamp saat pertama kali memakai kebijakan baru.
    $started = (int) ($_SESSION['login_at'] ?? $now);
    $last = (int) ($_SESSION['last_activity_at'] ?? $now);
    $role = (string) ($_SESSION['user']['role'] ?? '');

    if ($now >= simartSessionExpiresAt($started, $last, $role)) {
        // Hapus identitas autentikasi. Token CSRF anonim tetap bisa dipakai.
        simartExpireSession();
        return;
    }

    // Session dari versi lama wajib login ulang sekali agar memiliki fingerprint.
    if (!is_string($_SESSION['auth_password_fingerprint'] ?? null)) {
        simartExpireSession();
        return;
    }
    try {
        $pdo = require __DIR__ . '/database.php';
        if (!simartSessionAccountMatches($pdo)) {
            simartExpireSession();
            return;
        }
    } catch (Throwable $e) {
        // Jangan izinkan aksi autentikasi jika identitas tidak bisa diverifikasi.
        // Gangguan database bukan alasan untuk menghapus session yang masih valid.
        error_log('SIMART session verification: ' . get_class($e));
        http_response_code(503);
        header('Cache-Control: no-store');
        $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        if (is_string($path) && str_starts_with($path, '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Verifikasi sesi sementara tidak tersedia. Coba lagi.']);
        } else {
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Verifikasi sesi sementara tidak tersedia. Muat ulang halaman untuk mencoba lagi.';
        }
        exit;
    }
    $_SESSION['login_at'] = $started;
    $_SESSION['last_activity_at'] = $last;
}

function csrfStartSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
        || getenv('APP_FORCE_HTTPS') === '1';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    // Jangan biarkan GC default (24 menit) menghapus sesi sebelum kebijakan aplikasi.
    if ((int) ini_get('session.gc_maxlifetime') < SIMART_MEMBER_MAX_SESSION) {
        ini_set('session.gc_maxlifetime', (string) SIMART_MEMBER_MAX_SESSION);
    }
    session_start();
    simartSessionCheck();
    if (!simartSessionProbe() && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        simartSessionTouch();
    }
}

function csrfToken(): string
{
    csrfStartSession();

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfRequireValid(): void
{
    // Optional stale-page guard; not a replacement for authentication/authorization.
    csrfStartSession();
    $pageUser = $_SERVER['HTTP_X_SIMART_USER'] ?? null;
    if ($pageUser !== null && (!is_string($pageUser) || $pageUser !== (string) ($_SESSION['user']['id_user'] ?? 0))) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['success' => false, 'message' => 'Sesi atau akun telah berubah. Silakan masuk kembali.', 'code' => 'SESSION_CHANGED']);
        exit;
    }
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        return;
    }

    csrfStartSession();
    $submitted = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    $expected = $_SESSION['csrf_token'] ?? null;

    if (
        !is_string($submitted) || !is_string($expected)
        || strlen($submitted) !== 64
        || !hash_equals($expected, $submitted)
    ) {
        http_response_code(419);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'success' => false,
            'message' => 'Token keamanan tidak valid atau sesi berakhir. Muat ulang halaman dan coba lagi.',
            'code' => 'CSRF_INVALID',
        ]);
        exit;
    }
    if (!simartSessionProbe())
        simartSessionTouch();
}
