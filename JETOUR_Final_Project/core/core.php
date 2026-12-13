<?php
declare(strict_types=1);
/*
 * AI declaration
 * CSRF token, secure session: helping by AI, AI explained it to me.   
 * t(), money(), url(): helping by AI, AI explained it to me.
 */

require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/db_class.php';

date_default_timezone_set(APP_TIMEZONE);

// Error log
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__) . '/error/error.log');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

// Security headers
if (!headers_sent()) {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; "
         . "img-src 'self' data:; font-src 'self'; form-action 'self' https://checkout.paystack.com; frame-ancestors 'none'; "
         . "base-uri 'self'; object-src 'none'; media-src 'self'");
    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    header_remove('X-Powered-By');
}

// Secure session
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('jetour_session');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();

    // Auto logout
    $idle = (($_SESSION['user_role'] ?? '') === 'admin') ? ADMIN_IDLE_MINUTES : SESSION_IDLE_MINUTES;
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $idle * 60) {
        $_SESSION = isset($_SESSION['lang']) ? ['lang' => $_SESSION['lang']] : [];
        session_regenerate_id(true);
        $_SESSION['logged_out_idle'] = true;
    }
    $_SESSION['last_activity'] = time();

    // New session ID
    $_SESSION['created_at'] ??= time();
    if (time() - $_SESSION['created_at'] > 900) {
        session_regenerate_id(true);
        $_SESSION['created_at'] = time();
    }

    // Same browser
    $agent = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    if (isset($_SESSION['agent']) && !hash_equals($_SESSION['agent'], $agent)) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['agent'] = $agent;
}

// Language
if (isset($_GET['lang']) && is_string($_GET['lang']) && array_key_exists($_GET['lang'], LANGUAGES)) {
    $_SESSION['lang'] = $_GET['lang'];
}

// Blocked account
if (isset($_SESSION['user_id'])) {
    require_once dirname(__DIR__) . '/classes/UserClass.php';
    $me = (new UserClass())->getUserById((int) $_SESSION['user_id']);
    if ($me === null || $me['status'] !== 'active' || $me['role'] !== ($_SESSION['user_role'] ?? '')) {
        $suspended = $me !== null && $me['status'] !== 'active';
        $_SESSION = isset($_SESSION['lang']) ? ['lang' => $_SESSION['lang']] : [];
        session_regenerate_id(true);
        if ($suspended) {
            $_SESSION['error'] = msg('login.err_suspended');
        }
    }
    unset($me, $suspended);
}
if (!empty($_SESSION['logged_out_idle'])) {
    unset($_SESSION['logged_out_idle']);
    $_SESSION['error'] = msg('msg.idle');
}

// Escape HTML
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

// File version
function asset(string $path): string
{
    $file = dirname(__DIR__) . '/' . ltrim($path, '/');
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function get_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'admin';
}

function is_client(): bool
{
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'client';
}

function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['error'] ??= msg('msg.login_first');
        $_SESSION['after_login'] = $_SERVER['REQUEST_METHOD'] === 'GET' ? ($_SERVER['REQUEST_URI'] ?? '') : '';
        redirect('views/login.php');
    }
}

// Clients only
function require_client(): void
{
    require_login();
    if (!is_client()) {
        $_SESSION['error'] = msg('role.admin_no_shop');
        redirect('views/admin/admin_dashboard.php');
    }
}

// Admin only
function require_admin(): void
{
    if (!is_admin()) {
        error_log('Blocked admin access from ' . get_ip() . ' to ' . ($_SERVER['REQUEST_URI'] ?? ''));
        $_SESSION['error'] = msg('msg.no_access');
        redirect('index.php');
    }
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }
}

// CSRF token
function csrf_token(): string
{
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(419);
        exit('Your session has expired. Please go back, refresh the page and try again.');
    }
}

// Flash message
function show_messages(): string
{
    $html = '';
    foreach (['success', 'error'] as $type) {
        if (!empty($_SESSION[$type])) {
            $html .= '<div class="alert alert-' . $type . '" role="alert">' . e($_SESSION[$type]) . '</div>';
            unset($_SESSION[$type]);
        }
    }
    return $html;
}

// Format money
function money(int|float|null $amount): string
{
    return MONEY_SYMBOL . ' ' . number_format((float) $amount, 0, '.', ',');
}

function current_lang(): string
{
    return $_SESSION['lang'] ?? DEFAULT_LANG;
}

// Translate
function t(string $key, array $values = []): string
{
    static $texts = [];
    $lang = current_lang();
    $texts[$lang] ??= require __DIR__ . "/lang/{$lang}.php";
    $texts['en'] ??= require __DIR__ . '/lang/en.php';
    $text = e($texts[$lang][$key] ?? $texts['en'][$key] ?? $key);
    foreach ($values as $name => $value) {
        $text = str_replace('{' . $name . '}', e((string) $value), $text);
    }
    return $text;
}

// Raw text
function msg(string $key, array $values = []): string
{
    return html_entity_decode(t($key, $values), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// Switch language
function lang_url(string $lang): string
{
    $query = $_GET;
    $query['lang'] = $lang;
    $path = strtok($_SERVER['REQUEST_URI'] ?? '', '?') ?: url('index.php');
    return e($path . '?' . http_build_query($query));
}

// Translated field
function loc(array $row, string $field): string
{
    return (string) ($row[$field . '_' . current_lang()] ?? $row[$field . '_en'] ?? '');
}

// Read setting
function cfg(string $key): string
{
    static $values = null;
    if ($values === null) {
        require_once dirname(__DIR__) . '/classes/SettingsClass.php';
        try {
            $values = (new SettingsClass())->all();
        } catch (Throwable $e) {
            $values = [];
        }
    }
    $defaults = ['business_name' => 'JETOUR', 'deposit_percent' => '10', 'delivery_fee' => '0', 'import_fee' => '0', 'paperwork_fee' => '0'];
    return $values[$key] ?? $defaults[$key] ?? '';
}

function cfg_int(string $key): int
{
    return (int) cfg($key);
}

// Business name
function brand(): string
{
    return cfg('business_name') !== '' ? cfg('business_name') : APP_NAME;
}
