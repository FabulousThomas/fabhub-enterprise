<?php
/*
 * Make a backup from the command line, for a server cron job. Example (cPanel > Cron Jobs, daily at 2am):
 *   0 2 * * * php /home/USER/fabhub/app/cli/backup.php
 * Prints the backup file name, or the error (exit code 1).
 * Add --email to also email the database part to the team.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/bootstrap.php';

[$ok, $result] = Backup::create();
if (!$ok) {
    fwrite(STDERR, $result . PHP_EOL);
    exit(1);
}
log_activity('Automatic backup', $result . ' (cron)');
echo 'Backup created: app/backups/' . $result . PHP_EOL;

if (in_array('--email', $argv, true) || setting('backup_email') === '1') {
    [$sent, $message] = Backup::emailCopy($result);
    echo ($sent ? '' : 'Email not sent: ') . $message . PHP_EOL;
}
