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

// Where enquiry notifications are sent
define('MY_EMAIL', 'you@example.com');

// Telegram bot notifications (leave empty to disable)
define('TELE_CHAT_ID', '');
define('TELE_API_TOKEN', '');

// Allow visitors to create accounts at /users/register (default: off)
// define('ALLOW_REGISTRATION', true);
