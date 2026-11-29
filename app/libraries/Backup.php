<?php
/*
 * Backups of the database and uploaded images.
 *
 * Each backup is one .zip in app/backups/ (never web-accessible) holding:
 *   database.sql  full dump (structure + data) that phpMyAdmin or `mysql` can import
 *   uploads/      every image uploaded through the admin panel
 *   README.txt    how to restore
 *
 * Backups are made from the admin panel (Backups > Back up now), automatically once a day
 * when someone uses the admin panel, or by a server cron job running app/cli/backup.php.
 * Only the newest KEEP backups are kept.
 */
class Backup
{
    public const KEEP = 14;
    private const AUTO_EVERY = 86400; // automatic backup when the newest one is older than this
    private const NAME = '/^fabhub-backup-\d{8}-\d{6}-[a-f0-9]{6}\.zip$/';
    // Tables whose rows are temporary and not worth restoring (structure is still saved)
    private const SKIP_DATA = ['rate_limits'];

    public static function dir(): string
    {
        $dir = APPROOT . '/backups';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        // app/.htaccess already blocks web access; this keeps the folder closed even if it is moved
        if (!is_file($dir . '/.htaccess')) {
            @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
        }
        return $dir;
    }

    /*
     * Make a backup now. Returns [ok, fileName or error message].
     */
    public static function create(): array
    {
        if (!class_exists('ZipArchive')) {
            return [false, 'The PHP zip extension is not enabled on this server.'];
        }
        @set_time_limit(300);
        $dir = self::dir();
        if (!is_writable($dir)) {
            return [false, 'The backup folder (app/backups) is not writable.'];
        }

        $name = 'fabhub-backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.zip';
        $sqlFile = $dir . '/.dump-' . bin2hex(random_bytes(4)) . '.sql';
        $zipFile = $dir . '/' . $name;

        try {
            self::dumpDatabase($sqlFile);

            $zip = new ZipArchive();
            if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('The backup file could not be created.');
            }
            $zip->addFile($sqlFile, 'database.sql');
            $zip->addFromString('README.txt', self::readme());

            $uploads = dirname(APPROOT) . '/public/assets/img/uploads';
            if (is_dir($uploads)) {
                $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploads, FilesystemIterator::SKIP_DOTS));
                foreach ($it as $file) {
                    if ($file->isFile() && $file->getFilename() !== '.htaccess') {
                        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($uploads) + 1));
                        $zip->addFile($file->getPathname(), 'uploads/' . $relative);
                    }
                }
            }
            if (!$zip->close()) {
                throw new RuntimeException('The backup file could not be written.');
            }
        } catch (Throwable $e) {
            @unlink($zipFile);
            app_log('Backup failed: ' . $e->getMessage());
            return [false, 'Backup failed: ' . $e->getMessage()];
        } finally {
            @unlink($sqlFile);
        }

        self::prune();
        return [true, $name];
    }

    // Backups, newest first: [['name' => ..., 'size' => bytes, 'time' => unix time], ...]
    public static function all(): array
    {
        $list = [];
        foreach (glob(self::dir() . '/fabhub-backup-*.zip') ?: [] as $path) {
            $name = basename($path);
            if (preg_match(self::NAME, $name)) {
                $list[] = ['name' => $name, 'size' => (int) filesize($path), 'time' => (int) filemtime($path)];
            }
        }
        usort($list, fn($a, $b) => $b['time'] <=> $a['time'] ?: strcmp($b['name'], $a['name']));
        return $list;
    }

    // Full path of a backup by name, or null (names are checked, so no other file can be reached)
    public static function path(string $name): ?string
    {
        if (!preg_match(self::NAME, $name)) {
            return null;
        }
        $path = self::dir() . '/' . $name;
        return is_file($path) ? $path : null;
    }

    public static function delete(string $name): bool
    {
        $path = self::path($name);
        return $path !== null && @unlink($path);
    }

    // Unix time of the newest backup, or 0
    public static function lastTime(): int
    {
        $all = self::all();
        return $all ? $all[0]['time'] : 0;
    }

    /*
     * Make a backup if the newest one is more than a day old. Called on admin page loads, so
     * backups happen even on hosting without cron. A lock stops two requests running it at once.
     * When "email a copy" is on, the database part is also emailed to the team (an off-server copy).
     */
    public static function runAutomaticIfDue(): void
    {
        if (time() - self::lastTime() < self::AUTO_EVERY) {
            return;
        }
        $lock = @fopen(self::dir() . '/.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            return;
        }
        try {
            if (time() - self::lastTime() < self::AUTO_EVERY) {
                return; // another request just made one
            }
            [$ok, $result] = self::create();
            if ($ok) {
                log_activity('Automatic backup', $result);
                if (setting('backup_email') === '1') {
                    self::emailCopy($result);
                }
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    // Email the database dump from a backup (gzipped) to the team. Returns [ok, message].
    public static function emailCopy(string $name): array
    {
        $path = self::path($name);
        if (!$path) {
            return [false, 'Backup not found.'];
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true || ($sql = $zip->getFromName('database.sql')) === false) {
            return [false, 'The backup file could not be read.'];
        }
        $zip->close();
        $gz = gzencode($sql, 9);
        if (strlen($gz) > 15 * 1024 * 1024) {
            app_log('Backup email skipped: database dump is larger than 15 MB');
            return [false, 'The database is too large to email. Download the backup instead.'];
        }
        $file = preg_replace('/\.zip$/', '', $name) . '-database.sql.gz';
        [$ok, $error] = Notifier::sendBackup($file, $gz, date('j M Y, g:i A', filemtime($path)));
        if (!$ok) {
            app_log('Backup email failed: ' . $error);
        }
        return [$ok, $ok ? 'A copy of the database was emailed to the team.' : $error];
    }

    /* ---------------- internals ---------------- */

    private static function prune(): void
    {
        foreach (array_slice(self::all(), self::KEEP) as $old) {
            @unlink(self::dir() . '/' . $old['name']);
        }
    }

    private static function dumpDatabase(string $file): void
    {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_NUM,
        ]);
        $out = fopen($file, 'wb');
        if (!$out) {
            throw new RuntimeException('Could not write the database dump.');
        }

        fwrite($out, "-- " . SITENAME . " database backup\n-- Made " . date('c') . " from " . URLROOT . "\n-- Database: " . DB_NAME . "\n\n");
        fwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\nSET time_zone = '+00:00';\n\n");
        $pdo->exec("SET time_zone = '+00:00'");

        $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $q = '`' . str_replace('`', '``', $table) . '`';
            $create = $pdo->query("SHOW CREATE TABLE $q")->fetch()[1];
            fwrite($out, "-- Table $table\nDROP TABLE IF EXISTS $q;\n$create;\n\n");

            if (in_array($table, self::SKIP_DATA, true)) {
                continue;
            }
            $stmt = $pdo->query("SELECT * FROM $q");
            $batch = [];
            while (($row = $stmt->fetch()) !== false) {
                $batch[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)) . ')';
                if (count($batch) >= 100) {
                    fwrite($out, "INSERT INTO $q VALUES\n" . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                fwrite($out, "INSERT INTO $q VALUES\n" . implode(",\n", $batch) . ";\n");
            }
            fwrite($out, "\n");
        }
        fwrite($out, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($out);
    }

    private static function readme(): string
    {
        return SITENAME . " backup, made " . date('j M Y, g:i A') . "\n\n"
            . "HOW TO RESTORE\n\n"
            . "1. Database: open phpMyAdmin, select the site's database, choose Import and upload\n"
            . "   database.sql. (Or run: mysql -u USER -p DATABASE < database.sql)\n"
            . "   This replaces the tables with the contents of this backup.\n\n"
            . "2. Images: copy the uploads/ folder to public/assets/img/uploads/ on the server.\n\n"
            . "Note: passwords for SMTP and Telegram saved in the dashboard are encrypted with the\n"
            . "site's key (app/config/app_key.php). Keep a copy of that file; without it those two\n"
            . "settings must be entered again after a restore.\n";
    }
}
