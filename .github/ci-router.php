<?php
/*
 * Router for PHP's built-in web server, doing what public/.htaccess does on Apache.
 * Used by the GitHub checks; also handy locally:
 *   php -S 127.0.0.1:8000 -t public .github/ci-router.php
 * Optional environment variables FH_DB_NAME and FH_SITE_URL point it at another database / address.
 */
if (getenv('FH_DB_NAME')) {
    define('DB_NAME', getenv('FH_DB_NAME'));
}
if (getenv('FH_SITE_URL')) {
    define('SITE_URL', getenv('FH_SITE_URL'));
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$public = dirname(__DIR__) . '/public';

// Real files (CSS, JS, images) are served as they are
if ($path !== '/' && is_file($public . $path)) {
    return false;
}

$generated = ['/robots.txt' => 'seo/robots', '/sitemap.xml' => 'seo/sitemap'];
$_GET['url'] = $generated[$path] ?? ltrim($path, '/');
chdir($public);
require $public . '/index.php';
