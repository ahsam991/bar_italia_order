<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

// ---------- .env loader (simple KEY=VALUE, no Composer needed) ----------
function load_env(string $path): array {
    $env = [];
    if (is_file($path)) {
        foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;
            $pos = strpos($line, '=');
            if ($pos === false) continue;
            $key = trim(substr($line, 0, $pos));
            $val = trim(substr($line, $pos + 1));
            if (strlen($val) >= 2 && (($val[0] === '"' && substr($val, -1) === '"') || ($val[0] === "'" && substr($val, -1) === "'"))) {
                $val = substr($val, 1, -1);
            }
            $env[$key] = $val;
        }
    }
    return $env;
}
$GLOBALS['ENV'] = load_env(APP_ROOT . '/.env');
function env(string $key, string $default = ''): string {
    return $GLOBALS['ENV'][$key] ?? (getenv($key) !== false ? (string)getenv($key) : $default);
}

date_default_timezone_set(env('APP_TIMEZONE', 'Europe/London'));

// ---------- Database ----------
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $driver = strtolower(env('DB_CONNECTION', 'mysql'));
    if ($driver === 'sqlite') {
        $file = env('DB_DATABASE', 'storage/database.sqlite');
        if ($file[0] !== '/') $file = APP_ROOT . '/' . $file;
        @mkdir(dirname($file), 0775, true);
        $pdo = new PDO('sqlite:' . $file);
    } else {
        $host = env('DB_HOST', 'localhost');
        $port = env('DB_PORT', '3306');
        $name = env('DB_DATABASE', '');
        $user = env('DB_USERNAME', '');
        $pass = env('DB_PASSWORD', '');
        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass);
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}
function db_driver(): string { return db()->getAttribute(PDO::ATTR_DRIVER_NAME); }
function tables_ready(): bool {
    try {
        db()->query("SELECT 1 FROM orders LIMIT 1");
        db()->query("SELECT 1 FROM menu_items LIMIT 1");
        return true;
    } catch (Throwable $e) { return false; }
}

// ---------- Session ----------
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 30, // stay logged in on the phone for 30 days
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('baritalia_orders');
    session_start();
}
function csrf_token(): string {
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_check(): void {
    start_session();
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)$sent)) {
        json_out(['ok' => false, 'error' => 'Session expired. Refresh the page and try again.'], 419);
    }
}

// ---------- Helpers ----------
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($v): string { return '£' . number_format((float)$v, 2); }
function json_out(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function now_sql(): string { return date('Y-m-d H:i:s'); }
function fmt_time(?string $dt): string {
    if (!$dt) return '';
    $t = strtotime($dt);
    return $t ? date('d M, H:i', $t) : $dt;
}
function current_user(): ?array {
    start_session();
    return $_SESSION['user'] ?? null;
}
function require_login(): array {
    $u = current_user();
    if (!$u) { header('Location: index.php?page=login'); exit; }
    return $u;
}
function is_admin(): bool {
    $u = current_user();
    return $u && ($u['role'] ?? '') === 'admin';
}
function order_event(int $orderId, string $userCode, string $event, string $detail = ''): void {
    db()->prepare("INSERT INTO order_events (order_id, user_code, event, detail, created_at) VALUES (?,?,?,?,?)")
        ->execute([$orderId, $userCode, $event, $detail, now_sql()]);
}
function recalc_order(int $orderId): void {
    $st = db()->prepare("SELECT COALESCE(SUM(line_total),0) AS t FROM order_items WHERE order_id=?");
    $st->execute([$orderId]);
    $total = (float)$st->fetch()['t'];
    db()->prepare("UPDATE orders SET subtotal=?, total=?, updated_at=? WHERE id=?")
        ->execute([$total, $total, now_sql(), $orderId]);
}
