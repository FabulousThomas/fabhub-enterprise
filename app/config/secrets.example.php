<?php
// Copy this file to secrets.php (same folder) and fill in real values.
// secrets.php is ignored by git so credentials never end up in the repository.

// Public address of the site, no trailing slash (default: http://localhost/fabhub)
// define('SITE_URL', 'https://www.example.com');

// Database. On a live server use a dedicated user with a strong password, not root.
// define('DB_HOST', 'localhost');
// define('DB_USER', 'fabhub_app');
// define('DB_NAME', 'fabhub');
define('DB_PASS', '');

// Fallback address for enquiry notifications (used when "Send new leads to" is empty in the dashboard)
define('MY_EMAIL', 'you@example.com');

// Allow visitors to create accounts at /users/register (default: off)
// define('ALLOW_REGISTRATION', true);

// Optional: encryption key for the SMTP password and Telegram token saved in the dashboard.
// If not set, a key is generated automatically in app/config/app_key.php (keep that file
// with the site when you move servers).
// define('APP_KEY', 'a-long-random-string');

// Time zone for dates on the site and in the admin panel (default Africa/Lagos)
// define('APP_TIMEZONE', 'Africa/Lagos');

// ---------------------------------------------------------------------------
// EMAIL AND TELEGRAM NOTIFICATIONS
// Set these up in the admin panel under Site > Notifications. The constants
// below are optional fallbacks: they are only used for settings left empty there.
// ---------------------------------------------------------------------------
// define('MAIL_HOST', '');
// define('MAIL_PORT', 587);
// define('MAIL_ENCRYPTION', 'tls');      // 'tls' (port 587), 'ssl' (port 465) or '' (none)
// define('MAIL_USERNAME', '');
// define('MAIL_PASSWORD', '');
// define('MAIL_FROM', '');
// define('MAIL_FROM_NAME', 'FABHUB Website');
// define('NOTIFY_EMAIL', '');
// define('MAIL_SEND_RECEIPT', true);
// define('TELE_CHAT_ID', '');
// define('TELE_API_TOKEN', '');
