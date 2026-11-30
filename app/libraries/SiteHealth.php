<?php
/*
 * Checklist for Admin › Site health: what is set up, what needs attention before/after going live.
 * Each check: ['status' => ok|warn|fail|info, 'title' => ..., 'detail' => ..., 'fix' => [label, admin path] or null]
 */
class SiteHealth
{
    private Common $db;
    private bool $local;

    public function __construct(Common $db)
    {
        $this->db = $db;
        $host = strtolower((string) parse_url(URLROOT, PHP_URL_HOST));
        $this->local = in_array($host, ['localhost', '127.0.0.1', '::1'], true) || substr($host, -6) === '.local' || substr($host, -5) === '.test';
    }

    public function isLocal(): bool
    {
        return $this->local;
    }

    // [group label => [checks]]
    public function run(): array
    {
        return [
            'Security' => $this->security(),
            'Server' => $this->server(),
            'Notifications' => $this->notifications(),
            'Backups' => $this->backups(),
            'Content' => $this->content(),
            'Errors' => $this->errors(),
        ];
    }

    private static function check(string $status, string $title, string $detail = '', ?array $fix = null): array
    {
        return compact('status', 'title', 'detail', 'fix');
    }

    // On the local copy some live-server problems are expected; show them as notes instead of warnings
    private function liveOnly(string $status): string
    {
        return $this->local ? 'info' : $status;
    }

    private function security(): array
    {
        $c = [];
        $https = strpos(URLROOT, 'https://') === 0;
        $c[] = $https
            ? self::check('ok', 'HTTPS is on', 'The site address starts with https://.')
            : self::check($this->liveOnly('fail'), 'HTTPS is not on', 'Turn on SSL on the live server (most hosts include a free certificate), then set SITE_URL to the https:// address in app/config/secrets.php.');

        $c[] = defined('SITE_URL')
            ? self::check('ok', 'Site address is set', 'SITE_URL is ' . SITE_URL . '.')
            : self::check($this->liveOnly('warn'), 'Site address is not set', 'Using ' . URLROOT . '. Set SITE_URL in app/config/secrets.php on the live server so links in emails and the sitemap are right.');

        $c[] = !ini_get('display_errors')
            ? self::check('ok', 'Error details are hidden from visitors', 'Errors go to app/logs/error.log only.')
            : self::check('fail', 'Error details are shown to visitors', 'Set display_errors = Off; error details can reveal file paths and settings.');

        if (defined('APP_KEY') && APP_KEY !== '') {
            $c[] = self::check('ok', 'Encryption key is set', 'APP_KEY in secrets.php encrypts the SMTP password, Telegram token and two-step secrets.');
        } elseif (is_file(APPROOT . '/config/app_key.php')) {
            $c[] = self::check('ok', 'Encryption key exists', 'app/config/app_key.php encrypts the SMTP password, Telegram token and two-step secrets. Keep a copy of it, and copy it to the live server: without it those can\'t be read.');
        } else {
            $c[] = self::check('warn', 'No encryption key yet', 'One is created automatically the first time a secret is saved. Keep a copy of app/config/app_key.php once it exists.');
        }

        if (DB_USER === 'root') {
            $c[] = self::check($this->liveOnly('warn'), 'Database uses the root account', 'On the live server, create a database user with access to this database only and set DB_USER/DB_PASS in secrets.php.');
        } else {
            $c[] = self::check('ok', 'Database uses its own account', 'DB_USER is not root.');
        }
        if (DB_PASS === '') {
            $c[] = self::check($this->liveOnly('fail'), 'Database has no password', 'Set a strong DB_PASS in secrets.php on the live server.');
        }

        $c[] = ALLOW_REGISTRATION
            ? self::check('warn', 'Public sign-up is on', 'Anyone can create an account at /users/register. Turn ALLOW_REGISTRATION off unless you need it.')
            : self::check('ok', 'Public sign-up is off', 'Only accounts you add under Users can sign in.');

        $admins = $this->db->select("SELECT `email`, `totp_secret` <> '' AS has2fa FROM `users` WHERE `role` IN ('admin', 'editor')");
        $without = array_values(array_filter($admins, fn($u) => !(int) $u->has2fa));
        if (!$without) {
            $c[] = self::check('ok', 'Two-step login is on for everyone', count($admins) . ' account' . (count($admins) === 1 ? '' : 's') . ' protected.');
        } else {
            $names = implode(', ', array_map(fn($u) => html_entity_decode($u->email, ENT_QUOTES, 'UTF-8'), array_slice($without, 0, 5)));
            $c[] = self::check('warn', count($without) . ' of ' . count($admins) . ' accounts without two-step login', $names . '. Each person can turn it on under My account.', ['Set up yours', 'account#twostep']);
        }
        return $c;
    }

    private function server(): array
    {
        $c = [];
        $c[] = version_compare(PHP_VERSION, '8.1', '>=')
            ? self::check('ok', 'PHP ' . PHP_VERSION, 'Supported version.')
            : self::check('warn', 'PHP ' . PHP_VERSION . ' is old', 'Ask your host for PHP 8.2 or newer.');

        $need = [
            'pdo_mysql' => 'database',
            'mbstring' => 'text handling',
            'openssl' => 'encryption',
            'zip' => 'backups',
            'gd' => 'image uploads',
        ];
        $missing = [];
        foreach ($need as $ext => $why) {
            if (!extension_loaded($ext)) {
                $missing[] = "$ext ($why)";
            }
        }
        if (extension_loaded('gd') && !function_exists('imagewebp')) {
            $missing[] = 'WebP support in gd (image uploads)';
        }
        $c[] = $missing
            ? self::check('fail', 'Missing PHP extensions', implode(', ', $missing) . '. Ask your host to enable them.')
            : self::check('ok', 'PHP extensions', 'pdo_mysql, mbstring, openssl, zip and gd (with WebP) are available.');

        $folders = [
            'app/logs' => APPROOT . '/logs',
            'app/backups' => Backup::dir(),
            'public/assets/img/uploads' => dirname(APPROOT) . '/public/assets/img/uploads',
        ];
        $notWritable = array_keys(array_filter($folders, fn($p) => !is_dir($p) || !is_writable($p)));
        $c[] = $notWritable
            ? self::check('fail', 'Folders the site can\'t write to', implode(', ', $notWritable) . '. Make them writable (e.g. permissions 755 owned by the web user).')
            : self::check('ok', 'Folders are writable', 'Logs, backups and uploads can be saved.');

        $db = $this->db->selectSingle('SELECT VERSION() AS v');
        $c[] = self::check('info', 'Database ' . ($db->v ?? 'unknown'), 'Schema version ' . SCHEMA_VERSION . '.');
        return $c;
    }

    private function notifications(): array
    {
        $c = [];
        if (Notifier::emailConfigured()) {
            $to = notify_setting('notify_email') !== '' ? notify_setting('notify_email') : MY_EMAIL;
            $c[] = $to !== ''
                ? self::check('ok', 'Email is set up', 'New leads are emailed to ' . $to . '. Use "Send test email" on the dashboard to confirm it arrives.', ['Notifications', 'site/notifications'])
                : self::check('warn', 'Email is set up but nobody is notified', 'Fill in "Send new leads to".', ['Notifications', 'site/notifications']);
        } else {
            $c[] = self::check('warn', 'Email is not set up', 'New leads are saved but nobody is told, password reset links can\'t be sent, and replies can\'t be sent from the dashboard.', ['Set up email', 'site/notifications']);
        }
        $c[] = Notifier::telegramConfigured()
            ? self::check('ok', 'Telegram alerts are on', 'New leads are also sent to Telegram.')
            : self::check('info', 'Telegram alerts are off', 'Optional: get new leads on your phone instantly.', ['Notifications', 'site/notifications']);
        return $c;
    }

    private function backups(): array
    {
        $c = [];
        $last = Backup::lastTime();
        if (!$last) {
            $c[] = self::check('warn', 'No backups yet', 'Make one now; after that one is made automatically each day the dashboard is used.', ['Backups', 'backups']);
        } else {
            $days = (time() - $last) / 86400;
            // Calendar days, so a backup from yesterday evening isn't called "today" after midnight
            $ago = (int) round((strtotime('today') - strtotime(date('Y-m-d', $last))) / 86400);
            $when = $ago === 0 ? 'today' : ($ago === 1 ? 'yesterday' : $ago . ' days ago');
            $c[] = $days <= 2
                ? self::check('ok', 'Latest backup ' . $when, date('j M Y, g:i A', $last) . '. ' . count(Backup::all()) . ' kept on the server.', ['Backups', 'backups'])
                : self::check('warn', 'Latest backup was ' . $when, 'Automatic backups run when the dashboard is used. For a fixed schedule add a cron job: php app/cli/backup.php', ['Backups', 'backups']);
        }
        $c[] = setting('backup_email') === '1' && Notifier::emailConfigured()
            ? self::check('ok', 'A copy goes off the server', 'The database is emailed to the team after each automatic backup.')
            : self::check('warn', 'Backups are only on this server', 'If the server is lost, so are the backups. Turn on the emailed copy, or download a backup now and then.', ['Backups', 'backups']);
        return $c;
    }

    private function content(): array
    {
        $c = [];
        $projects = content_items('portfolio');
        $caseStudies = count(array_filter($projects, fn($p) => trim(($p['challenge'] ?? '') . ($p['solution'] ?? '') . ($p['results'] ?? '')) !== ''));
        $c[] = $caseStudies
            ? self::check('ok', $caseStudies . ' case stud' . ($caseStudies === 1 ? 'y' : 'ies'), 'Projects with challenge, solution or results written.')
            : self::check('info', 'No case studies yet', 'Add the challenge, what you built and the results to a project; it then gets its own page.', ['Portfolio', 'content/portfolio']);

        $counts = [
            ['testimonial', 'testimonials', 'Client quotes build trust; the section appears once you add one.', 'content/testimonial'],
            ['team', 'team members', 'Shown on the About page once you add someone.', 'content/team'],
        ];
        foreach ($counts as [$type, $label, $hint, $path]) {
            $n = count(content_items($type));
            $c[] = $n
                ? self::check('ok', $n . ' ' . ($n === 1 ? rtrim($label, 's') : $label), 'Shown on the site.')
                : self::check('info', 'No ' . $label . ' yet', $hint, ['Add', $path . '/new']);
        }
        $posts = count(published_posts());
        $c[] = $posts
            ? self::check('ok', $posts . ' published blog post' . ($posts === 1 ? '' : 's'), 'Listed under Insights and in the sitemap.')
            : self::check('info', 'No blog posts yet', 'Articles help people find you on Google; the Insights page appears with the first one.', ['Write a post', 'content/post/new']);

        $c[] = setting('analytics_plausible') !== '' || setting('analytics_ga4') !== ''
            ? self::check('ok', 'Visitor analytics are on', 'Set under Search & sharing.')
            : self::check('info', 'No visitor analytics', 'Optional: see how many people visit and which pages they read.', ['Search & sharing', 'site/seo']);
        return $c;
    }

    private function errors(): array
    {
        $c = [];
        $log = APPROOT . '/logs/error.log';
        if (!is_file($log) || filesize($log) === 0) {
            return [self::check('ok', 'No PHP errors logged', 'app/logs/error.log is empty.')];
        }
        $size = filesize($log);
        $recent = [];
        $since = date('Y-m-d', strtotime('-7 days'));
        foreach ($this->tail($log, 400) as $line) {
            if (strpos($line, 'Error: [') !== false && preg_match('/^\[(\d{4}-\d{2}-\d{2})/', $line, $m) && $m[1] >= $since) {
                $recent[] = $line;
            }
        }
        if (!$recent) {
            $c[] = self::check('ok', 'No PHP errors in the last 7 days', 'Only routine entries (like pages that don\'t exist) were logged.');
        } else {
            $sample = array_map(fn($l) => preg_replace('/ ->> .*[\/\\\\]/', ' in ', mb_substr($l, 0, 220)), array_slice(array_unique($recent), -3));
            $c[] = self::check('warn', count($recent) . ' PHP warning' . (count($recent) === 1 ? '' : 's') . ' in the last 7 days', implode("\n", $sample)
                . "\nOnce you've looked at them, clear the log to see only new ones.", ['Clear log', 'health/clearlog']);
        }
        if ($size > 5 * 1024 * 1024) {
            $c[] = self::check('warn', 'Error log is large', round($size / 1048576, 1) . ' MB. It can be emptied safely (app/logs/error.log).');
        }
        return $c;
    }

    // Last $lines lines of a file without reading all of it
    private function tail(string $file, int $lines): array
    {
        $size = (int) @filesize($file);
        $fh = $size > 0 ? @fopen($file, 'rb') : false;
        if (!$fh) {
            return []; // missing or empty
        }
        $chunk = min($size, 256 * 1024);
        fseek($fh, -$chunk, SEEK_END);
        $data = (string) fread($fh, $chunk);
        fclose($fh);
        return array_slice(preg_split('/\r?\n/', trim($data)), -$lines);
    }
}
