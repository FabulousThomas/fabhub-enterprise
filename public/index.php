<?php
require_once '../app/bootstrap.php';

try {
   $init = new Core();
} catch (Throwable $e) {
   // Unknown controller/method (or any uncaught error): log it and show a friendly 404
   error_log('[' . date('Y-m-d H:i:s') . '] ' . $e->getMessage() . PHP_EOL, 3, __DIR__ . '/error_log.txt');
   http_response_code(404);
   $data = ['title' => 'Page not found'];
   require APPROOT . '/views/404.php';
}
