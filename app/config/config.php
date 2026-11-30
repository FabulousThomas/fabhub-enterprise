<?php

// SECURE SESSION COOKIE
// httponly: scripts can't read it; SameSite=Lax: not sent on cross-site form posts;
// secure: only over HTTPS (when the site is served over HTTPS).
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('fabhub_session');
session_set_cookie_params([
   'lifetime' => 0,
   'path' => '/',
   'secure' => $isHttps,
   'httponly' => true,
   'samesite' => 'Lax',
]);
session_start();

// Sign signed-in users out after 2 hours of inactivity
if (!empty($_SESSION['email']) && isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 7200) {
   $_SESSION = [];
   session_regenerate_id(true);
}
$_SESSION['last_activity'] = time();

// SECURITY HEADERS
if (!headers_sent()) {
   header_remove('X-Powered-By');
   header('X-Frame-Options: SAMEORIGIN');            // no embedding the site in other sites' frames
   header('X-Content-Type-Options: nosniff');
   header('Referrer-Policy: strict-origin-when-cross-origin');
   header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
   if ($isHttps) {
      header('Strict-Transport-Security: max-age=31536000'); // keep using HTTPS once visited
   }
}

// CONTENT SECURITY POLICY: the browser only runs scripts from this site, the listed CDNs and
// analytics, plus inline <script> tags carrying this request's nonce (see csp_nonce()).
// An injected <script> or onclick="..." is blocked. Add a host here if you embed something new.
define('CSP_NONCE', base64_encode(random_bytes(16)));
if (!headers_sent() && PHP_SAPI !== 'cli') {
   $csp = [
      "default-src 'self'",
      "script-src 'self' 'nonce-" . CSP_NONCE . "' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://plausible.io https://www.googletagmanager.com",
      "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net",
      "font-src 'self' https://fonts.gstatic.com data:",
      "img-src 'self' data: https://*.google-analytics.com https://*.googletagmanager.com",
      "connect-src 'self' https://plausible.io https://*.google-analytics.com https://*.analytics.google.com https://*.googletagmanager.com",
      "frame-src 'self'",
      "object-src 'none'",
      "base-uri 'self'",
      "form-action 'self'",
      "frame-ancestors 'self'",
   ];
   if ($isHttps) {
      $csp[] = 'upgrade-insecure-requests';
   }
   header('Content-Security-Policy: ' . implode('; ', $csp));
}

// LOCAL SECRETS (DB password, emails, API tokens) live in secrets.php, which git ignores.
// Copy secrets.example.php to secrets.php to set them up.
if (file_exists(__DIR__ . '/secrets.php')) {
   require_once __DIR__ . '/secrets.php';
}
// Time zone for dates shown on the site and in the admin panel (override APP_TIMEZONE in secrets.php)
defined('APP_TIMEZONE') || define('APP_TIMEZONE', 'Africa/Lagos');
date_default_timezone_set(APP_TIMEZONE);
defined('DB_PASS') || define('DB_PASS', '');
defined('MY_EMAIL') || define('MY_EMAIL', '');
defined('TELE_CHAT_ID') || define('TELE_CHAT_ID', '');
defined('TELE_API_TOKEN') || define('TELE_API_TOKEN', '');
// Email notification defaults (set real values in secrets.php)
defined('MAIL_HOST') || define('MAIL_HOST', '');
defined('MAIL_PORT') || define('MAIL_PORT', 587);
defined('MAIL_ENCRYPTION') || define('MAIL_ENCRYPTION', 'tls');
defined('MAIL_USERNAME') || define('MAIL_USERNAME', '');
defined('MAIL_PASSWORD') || define('MAIL_PASSWORD', '');
defined('MAIL_FROM') || define('MAIL_FROM', '');
defined('MAIL_FROM_NAME') || define('MAIL_FROM_NAME', 'Website');
defined('NOTIFY_EMAIL') || define('NOTIFY_EMAIL', '');
defined('MAIL_SEND_RECEIPT') || define('MAIL_SEND_RECEIPT', true);

// Definitions of everything editable in the admin panel
require_once __DIR__ . '/content.php';

// DATABASE PARAMS (override any of these in secrets.php on each server)
defined('DB_HOST') || define('DB_HOST', 'localhost');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_NAME') || define('DB_NAME', 'fabhub');

// SITE PARAMS
// App root directory
define('APPROOT', dirname(dirname(__FILE__)));
// Url root / EXAMPLE: "https://github.com/FabulousThomas"
// Set SITE_URL in secrets.php on the live server, e.g. https://www.fabhub.com
define('URLROOT', rtrim(defined('SITE_URL') ? SITE_URL : 'http://localhost/fabhub', '/'));
// Site Name
define('SITENAME', 'FABHUB ENTERPRISE LIMITED');
// SITE LOGO
define("SITELOGO", "<img src='" . URLROOT . "/assets/img/logo/fabhub-text.png' alt='fabhub' style='width: 150px; max-height: auto; margin-right: 8px;'>");
define('APPVERSION', '3.1.0');

// PUBLIC SIGN-UP at /users/register. Off: only existing accounts can log in.
// Set to true (here or in secrets.php) if visitors should be able to create accounts.
defined('ALLOW_REGISTRATION') || define('ALLOW_REGISTRATION', false);


// DATABASE SETUP
// Tables are created by app/config/schema.php. It runs once per schema version (and again
// whenever SCHEMA_VERSION is bumped), not on every request.
define('SCHEMA_VERSION', 10);
$schemaMarker = APPROOT . '/logs/schema-v' . SCHEMA_VERSION;
if (!file_exists($schemaMarker)) {
   require_once __DIR__ . '/schema.php';
   if (fh_run_schema()) {
      @file_put_contents($schemaMarker, date('c'));
   }
}
