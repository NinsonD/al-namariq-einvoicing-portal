<?php
declare(strict_types=1);

require_once __DIR__ . '/fields.php';
require_once __DIR__ . '/ui.php';

const FILE_LIMIT = 8 * 1024 * 1024;

function settings(): array
{
    static $config;
    if ($config === null) {
        $path = __DIR__ . '/config.php';
        if (!is_file($path)) {
            http_response_code(503);
            exit('Application setup is required. See the cPanel installation guide.');
        }
        $config = require $path;
    }
    return $config;
}

function start_app(bool $admin = false): void
{
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $routes = $admin ? ['/admin/', '/admin/index.php'] : ['/', '/index.php', '/form.php', '/confirmation.php'];
    if (!in_array($requestPath, $routes, true)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        exit('Page not found.');
    }
    ini_set('display_errors', '0');
    set_exception_handler(static function (Throwable $error): void {
        error_log('Namariq e-invoicing: ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
        }
        echo tr('The service is temporarily unavailable. Please try again.', 'الخدمة غير متاحة مؤقتاً. يرجى المحاولة مرة أخرى.');
    });
    date_default_timezone_set('Asia/Dubai');
    $config = settings();
    $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    if ($config['https_only'] && !$https) {
        $path = $_SERVER['REQUEST_URI'] ?? '/';
        $target = str_starts_with($path, '/') && !str_starts_with($path, '//') ? $path : '/';
        header('Location: ' . $config['origin'] . $target, true, 308);
        exit;
    }

    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; object-src 'none'; form-action 'self'");
    if ($https && $config['https_only']) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name($admin ? 'namariq_accounts' : 'namariq_einvoice');
    session_set_cookie_params([
        'path' => $admin ? '/admin/' : '/',
        'secure' => $https || $config['https_only'],
        'httponly' => true,
        'samesite' => $admin ? 'Strict' : 'Lax',
    ]);
    session_start();
    $requestedLanguage = $_GET['lang'] ?? $_POST['lang'] ?? null;
    if (!$admin && in_array($requestedLanguage, ['en', 'ar'], true)) {
        $_SESSION['lang'] = $requestedLanguage;
    }
    $GLOBALS['lang'] = $admin ? 'en' : ($_SESSION['lang'] ?? 'en');
}

function db(): PDO
{
    static $pdo;
    if ($pdo === null) {
        $config = settings();
        $pdo = new PDO(
            "mysql:host={$config['db_host']};port={$config['db_port']};dbname={$config['db_name']};charset=utf8mb4",
            $config['db_user'],
            $config['db_password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
        $pdo->exec("SET time_zone = '+04:00'");
    }
    return $pdo;
}

function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function redirect(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

function csrf_input(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function csrf_valid(): bool
{
    return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], input($_POST, 'csrf'));
}

function input(array $source, string $key): string
{
    return is_string($source[$key] ?? null) ? trim($source[$key]) : '';
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function valid_date(string $value): bool
{
    if (!preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $value, $parts)) {
        return false;
    }
    return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
}

function digits(string $value): string
{
    return strtr($value, array_combine(
        preg_split('//u', '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY),
        str_split('01234567890123456789')
    ));
}

function rate_allowed(string $action, int $limit, int $seconds, ?string $subject = null): bool
{
    $now = time();
    $window = intdiv($now, $seconds);
    $subject ??= $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $bucket = hash('sha256', $action . '|' . $subject . '|' . $window);
    query(
        'INSERT INTO rate_limits (bucket, hits, expires_at) VALUES (?, 1, FROM_UNIXTIME(?))
         ON DUPLICATE KEY UPDATE hits = LEAST(hits + 1, ?)',
        [$bucket, ($window + 1) * $seconds, $limit + 1]
    );
    $hits = query('SELECT hits FROM rate_limits WHERE bucket = ?', [$bucket])->fetchColumn();
    if (random_int(1, 50) === 1) {
        query('DELETE FROM rate_limits WHERE expires_at < NOW() LIMIT 500');
    }
    if ($hits !== false && (int) $hits <= $limit) {
        return true;
    }
    http_response_code(429);
    header('Retry-After: ' . (($window + 1) * $seconds - $now));
    return false;
}

function within(string $path, string $directory): bool
{
    $path = str_replace('\\', '/', $path);
    $directory = rtrim(str_replace('\\', '/', $directory), '/') . '/';
    return str_starts_with($path . '/', $directory);
}

function private_directory(): string
{
    $path = settings()['upload_dir'];
    if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) {
        throw new RuntimeException('Cannot create private storage.');
    }
    $storage = realpath($path);
    $public = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($storage === false || $public === false || within($storage, $public) || !is_writable($storage)) {
        throw new RuntimeException('Private storage must be writable and outside the document root.');
    }
    return $storage;
}

function message_page(string $title, string $copy, int $code, bool $admin = false): void
{
    http_response_code($code);
    page_start($title, $admin);
    echo '<section class="container shell panel narrow mt-5"><h1>' . e($title) . '</h1><p>' . e($copy) . '</p><a href="'
        . ($admin ? '/admin/' : '/') . '">' . e(tr('Go back', 'العودة')) . '</a></section>';
    page_end($admin);
    exit;
}
