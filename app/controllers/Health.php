<?php
/*
 * /health : a tiny status check for uptime monitors (UptimeRobot, Better Stack, Pingdom...).
 * 200 {"status":"ok"} when the site and database work, 503 {"status":"error"} when they don't.
 * Reveals nothing else about the server.
 */
class Health extends Controller
{
    public function index()
    {
        $ok = true;
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ]);
            $ok = (int) $pdo->query('SELECT 1')->fetchColumn() === 1;
        } catch (Throwable $e) {
            $ok = false;
            error_log('Health check: database unavailable');
        }

        http_response_code($ok ? 200 : 503);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        echo json_encode(['status' => $ok ? 'ok' : 'error', 'database' => $ok ? 'ok' : 'unavailable', 'time' => gmdate('c')]);
    }
}
