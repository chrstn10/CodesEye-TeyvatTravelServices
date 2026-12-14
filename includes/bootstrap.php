<?php
/**
 * Application bootstrap.
 *
 * Included first by every page, API endpoint and form action. Loads the
 * settings and helpers, opens the session and sends security headers.
 *
 * Before including it, set $PH_ROOT to the path back to the site root:
 * '' for root pages (index.php) and '../' for pages inside a folder
 * (account/, director/, api/, actions/).
 */
define('PH_APP', true);

require __DIR__ . '/config.php';

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

if (!isset($PH_ROOT)) {
    $PH_ROOT = '';
}

// Security headers: no MIME sniffing, no framing by other sites, minimal referrer data.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

// Session cookie: hidden from JavaScript (HttpOnly) and not sent on cross-site requests (SameSite=Lax).
// Command-line scripts (scripts/) have no browser, so they skip the session.
if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_name('PHSESSID');
    session_start();
}

require __DIR__ . '/helpers.php';
require __DIR__ . '/validate.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/packages.php';
require __DIR__ . '/view.php';
require __DIR__ . '/portal.php';
require __DIR__ . '/mailer.php';
require __DIR__ . '/autocancel.php';

// Cancel unpaid bookings past their deadline (checked about once a minute).
if (PHP_SAPI !== 'cli') {
    auto_cancel_tick();
}
