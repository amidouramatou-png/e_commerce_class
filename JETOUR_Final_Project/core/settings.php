<?php
/*
 * AI declaration
 * detect_base_url(): helping by AI, AI explained it to me.
 */
// Site address
define('SITE_URL', '');
// Allowed hosts
define('ALLOWED_HOSTS', ['localhost', '127.0.0.1', '169.239.251.102']);

// Find address
function detect_base_url(): string
{
    if (SITE_URL !== '') {
        return rtrim(SITE_URL, '/');
    }
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $name = preg_replace('/:\d+$/', '', $host);
    if ($host === '' || !preg_match('/^[a-z0-9.\-]+(:\d{1,5})?$/', $host) || !in_array($name, ALLOWED_HOSTS, true)) {
        $host = 'localhost';
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443;
    // Project path
    $root = realpath(dirname(__DIR__));
    $file = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $path = '/JETOUR';
    if ($root !== false && $file !== false && str_starts_with($file, $root)) {
        $inside = str_replace('\\', '/', substr($file, strlen($root)));
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        if ($inside !== '' && str_ends_with($script, $inside)) {
            $path = substr($script, 0, -strlen($inside));
        }
    }
    return ($https ? 'https://' : 'http://') . $host . rtrim($path, '/');
}
define('BASE_URL', detect_base_url());

// Debug off
define('APP_DEBUG', false);

define('APP_NAME', 'JETOUR');
define('APP_TIMEZONE', 'Africa/Niamey');
define('CURRENCY', 'GHS');
define('MONEY_SYMBOL', 'GH₵');

// Security rules
define('PASSWORD_MIN_LENGTH', 10);
define('MAX_LOGIN_ATTEMPTS', 5);     // max tries
define('LOCK_MINUTES', 15);
define('MAX_ATTEMPTS_PER_IP', 20);   // per IP
define('SESSION_IDLE_MINUTES', 30);
define('ADMIN_IDLE_MINUTES', 15);

// Photos
define('UPLOAD_MAX_BYTES', 4 * 1024 * 1024);
define('UPLOAD_MAX_PER_VEHICLE', 8);
define('VIDEO_MAX_BYTES', 20 * 1024 * 1024);      // video size

// Admin setup code
define('ADMIN_SETUP_CODE', '');

// Payment mode
// No key, test
define('PAYMENT_MODE', 'paystack');
define('PAYSTACK_CURRENCY', 'GHS');        // Ghana cedis

// Languages
define('LANGUAGES', ['fr' => 'Français', 'en' => 'English']);
define('DEFAULT_LANG', 'fr');
