<?php

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

/*
 * Notifications for new enquiries and contact messages.
 *
 * Channels (each switched on in app/config/secrets.php):
 *  - Email to the team, receipt email to the visitor, Telegram
 * Configured in the admin panel under Site > Notifications. Values saved there win;
 * otherwise the matching constants in app/config/secrets.php are used (see notify_setting()).
 *
 * A failing channel is logged and skipped; it never stops the form from being saved.
 */
class Notifier
{
    private static $lastError = '';

    // Current value of a notification setting (dashboard first, then secrets.php)
    private static function conf(string $key): string
    {
        return notify_setting($key);
    }

    public static function telegramConfigured(): bool
    {
        return self::conf('telegram_token') !== '' && self::conf('telegram_chat_id') !== '';
    }

    // Send a test Telegram message; returns [ok, message] for the admin panel
    public static function sendTelegramTest(): array
    {
        if (!self::telegramConfigured()) {
            return [false, 'Telegram is not set up. Add a bot token and chat ID under Site > Notifications.'];
        }
        $ok = self::telegram('Test message from ' . SITENAME . ' (' . URLROOT . '). Telegram notifications are working.');
        return $ok
            ? [true, 'Test message sent. Check your Telegram chat.']
            : [false, 'Telegram did not accept the message. Check the bot token and chat ID, and that you have started a chat with the bot.'];
    }

    // True when enough SMTP settings exist to send email
    public static function emailConfigured(): bool
    {
        return self::conf('mail_host') !== '' && self::fromAddress() !== '' && class_exists(PHPMailer::class);
    }

    /*
     * Announce a new lead.
     * $kind:   'enquiry' or 'message'
     * $lead:   ['name' => ..., 'email' => ..., 'reference' => ..., 'fields' => [label => value], 'message' => ...]
     *          Values may be HTML-escaped (as stored by the forms); they are decoded here.
     * $adminUrl: link to the item in the admin panel
     */
    public static function newLead(string $kind, array $lead, string $adminUrl): void
    {
        $lead = self::decode($lead);
        $isEnquiry = $kind === 'enquiry';
        $label = $isEnquiry ? 'enquiry' : 'message';
        $topic = $lead['fields'][$isEnquiry ? 'Service' : 'Subject'] ?? '';
        $subject = 'New ' . $label . ' from ' . $lead['name'] . ($topic !== '' ? ' — ' . $topic : '');

        // 1. Email to the team
        if (self::emailConfigured()) {
            $to = self::recipients();
            $teamOk = false;
            if ($to) {
                $teamOk = self::send(
                    $to,
                    $subject,
                    self::teamHtml($label, $lead, $adminUrl),
                    self::teamText($label, $lead, $adminUrl),
                    $lead['email'],
                    $lead['name']
                );
            } else {
                app_log('Email notification skipped: no NOTIFY_EMAIL or MY_EMAIL set');
            }

            // 2. Receipt to the visitor (skipped if the mail server just failed, to avoid a second wait)
            if ($teamOk && self::conf('mail_send_receipt') === '1' && filter_var($lead['email'], FILTER_VALIDATE_EMAIL)) {
                self::send(
                    [$lead['email']],
                    'We received your ' . $label . ' — ' . SITENAME,
                    self::receiptHtml($label, $lead),
                    self::receiptText($label, $lead),
                    self::recipients()[0] ?? '',
                    SITENAME
                );
            }
        }

        // 3. Telegram
        if (self::conf('telegram_token') !== '' && self::conf('telegram_chat_id') !== '') {
            $lines = ['--- NEW ' . strtoupper($label) . ' ---', 'Reference: ' . $lead['reference'], 'Name: ' . $lead['name'], 'Email: ' . $lead['email']];
            foreach ($lead['fields'] as $k => $v) {
                if ($v !== '') $lines[] = "$k: $v";
            }
            $lines[] = 'Message: ' . $lead['message'];
            $lines[] = 'Open: ' . $adminUrl;
            self::telegram(implode(PHP_EOL, $lines));
        }
    }

    /*
     * Email written by an admin (a reply or a new message).
     * $body is plain text as typed; $quote optionally holds the original message being answered:
     *   ['name' => ..., 'date' => ..., 'text' => ...]
     * Replies from the recipient go to the team inbox. Returns [ok, error].
     */
    public static function sendDirect(string $toEmail, string $toName, string $subject, string $body, ?array $quote = null): array
    {
        if (!self::emailConfigured()) {
            return [false, 'Email is not set up yet. Add your SMTP details under Site > Notifications.'];
        }
        if (!PHPMailer::validateAddress($toEmail)) {
            return [false, 'That email address is not valid.'];
        }

        $html = '<div style="color:#0f172a;font-size:15px;line-height:1.7">' . nl2br(self::h($body)) . '</div>';
        $text = $body;
        if ($quote && trim($quote['text'] ?? '') !== '') {
            $intro = 'On ' . $quote['date'] . ', ' . $quote['name'] . ' wrote:';
            $html .= '<div style="margin-top:24px;padding-left:14px;border-left:3px solid #e2e8f0;color:#64748b;font-size:14px;line-height:1.6">'
                . '<p style="margin:0 0 6px">' . self::h($intro) . '</p>' . nl2br(self::h($quote['text'])) . '</div>';
            // Quote the original in the plain-text version, marking every line with "> "
            $quoted = '> ' . str_replace("\n", "\n> ", str_replace("\r\n", "\n", $quote['text']));
            $text .= "\n\n" . $intro . "\n" . $quoted;
        }
        $html .= '<p style="margin:28px 0 0;color:#64748b;font-size:13px">' . self::h(SITENAME) . ' &middot; <a href="' . self::h(URLROOT) . '" style="color:#bf2118">' . self::h(preg_replace('#^https?://#', '', URLROOT)) . '</a></p>';

        $team = self::recipients();
        $ok = self::send([$toEmail], $subject, self::layout($html), $text . "\n\n— " . SITENAME . "\n" . URLROOT . "\n", $team[0] ?? '', SITENAME);
        return [$ok, $ok ? '' : self::$lastError];
    }

    // Send a test email to the team; returns [ok, message] for the admin panel
    public static function sendTest(): array
    {
        if (!self::emailConfigured()) {
            return [false, 'Email is not set up yet. Add your SMTP details under Site > Notifications.'];
        }
        $to = self::recipients();
        if (!$to) {
            return [false, 'No recipient. Fill in "Send new leads to" under Site > Notifications.'];
        }
        $body = self::layout('<h1 style="margin:0 0 12px;font-size:20px;color:#0f172a">Email notifications are working</h1>'
            . '<p style="margin:0;color:#334155;font-size:15px;line-height:1.6">New enquiries and contact messages from ' . self::h(URLROOT) . ' will be sent to this address.</p>');
        $ok = self::send($to, 'Test email from ' . SITENAME, $body, "Email notifications are working.\n\nNew enquiries and messages from " . URLROOT . " will be sent to this address.\n");
        return $ok
            ? [true, 'Test email sent to ' . implode(', ', $to) . '. Check the inbox (and spam folder).']
            : [false, 'Sending failed: ' . self::$lastError];
    }

    // Email the database part of a backup to the team (an off-server copy). Returns [ok, error].
    public static function sendBackup(string $fileName, string $contents, string $madeAt): array
    {
        if (!self::emailConfigured()) {
            return [false, 'Email is not set up yet. Add your SMTP details under Site > Notifications.'];
        }
        $to = self::recipients();
        if (!$to) {
            return [false, 'No recipient. Fill in "Send new leads to" under Site > Notifications.'];
        }
        $html = self::layout('<h1 style="margin:0 0 12px;font-size:20px;color:#0f172a">Website backup</h1>'
            . '<p style="margin:0 0 12px;color:#334155;font-size:15px;line-height:1.6">Attached is the database backup of ' . self::h(URLROOT) . ' made on ' . self::h($madeAt) . '. Keep this email: it is a copy of your enquiries, messages and site content stored away from the server.</p>'
            . '<p style="margin:0;color:#64748b;font-size:13px;line-height:1.6">To restore it, unzip the .gz file and import the .sql file in phpMyAdmin. Uploaded images are only in the full backup in the admin panel (Backups).</p>');
        $text = "Website backup\n\nAttached is the database backup of " . URLROOT . " made on $madeAt.\n"
            . "Keep this email: it is a copy of your enquiries, messages and site content stored away from the server.\n";
        $ok = self::send($to, 'Backup of ' . SITENAME . ' — ' . $madeAt, $html, $text, '', '', [$fileName => $contents]);
        return [$ok, $ok ? '' : self::$lastError];
    }

    // Password reset link for a staff account. Returns true when the mail server accepted it.
    public static function sendPasswordReset(string $toEmail, string $toName, string $link, int $minutes): bool
    {
        if (!self::emailConfigured() || !PHPMailer::validateAddress($toEmail)) {
            return false;
        }
        $html = self::layout('<h1 style="margin:0 0 12px;font-size:20px;color:#0f172a">Reset your password</h1>'
            . '<p style="margin:0 0 18px;color:#334155;font-size:15px;line-height:1.6">Hi ' . self::h($toName) . ', someone (hopefully you) asked to reset the password for your ' . self::h(SITENAME) . ' admin account.</p>'
            . '<p style="margin:0 0 18px"><a href="' . self::h($link) . '" style="display:inline-block;background:#bf2118;color:#fff;text-decoration:none;padding:12px 22px;border-radius:8px;font-weight:600">Choose a new password</a></p>'
            . '<p style="margin:0;color:#64748b;font-size:13px;line-height:1.6">The link works once and expires in ' . $minutes . ' minutes. If you did not ask for this, ignore this email; your password stays the same.</p>');
        $text = "Reset your password\n\nHi $toName, someone (hopefully you) asked to reset the password for your " . SITENAME . " admin account.\n\n"
            . "Choose a new password: $link\n\nThe link works once and expires in $minutes minutes. If you did not ask for this, ignore this email.\n";
        return self::send([$toEmail], 'Reset your password — ' . SITENAME, $html, $text);
    }

    /* ---------------- channels ---------------- */

    // $attachments: [fileName => file contents]
    private static function send(array $to, string $subject, string $html, string $text, string $replyTo = '', string $replyName = '', array $attachments = []): bool
    {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = self::conf('mail_host');
            $mail->Port = (int) (self::conf('mail_port') ?: 587);
            $mail->SMTPAuth = self::conf('mail_username') !== '';
            $mail->Username = self::conf('mail_username');
            $mail->Password = self::conf('mail_password');
            $encryption = self::conf('mail_encryption');
            if ($encryption === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($encryption === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure = '';
                $mail->SMTPAutoTLS = false;
            }
            $mail->Timeout = 10;            // don't keep the visitor waiting on a slow mail server
            $mail->CharSet = PHPMailer::CHARSET_UTF8;

            $mail->setFrom(self::fromAddress(), self::conf('mail_from_name') ?: SITENAME);
            foreach ($to as $address) {
                $mail->addAddress($address);
            }
            if ($replyTo !== '' && PHPMailer::validateAddress($replyTo)) {
                $mail->addReplyTo($replyTo, self::oneLine($replyName));
            }

            $mail->isHTML(true);
            $mail->Subject = self::oneLine($subject);
            $mail->Body = $html;
            $mail->AltBody = $text;
            foreach ($attachments as $fileName => $contents) {
                $mail->addStringAttachment($contents, $fileName);
            }
            $mail->send();
            return true;
        } catch (MailException $e) {
            // Never log the password; PHPMailer's ErrorInfo doesn't include it
            self::$lastError = $mail->ErrorInfo;
            app_log('Email to ' . implode(', ', $to) . ' failed: ' . $mail->ErrorInfo);
            return false;
        }
    }

    private static function telegram(string $text): bool
    {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query(['chat_id' => self::conf('telegram_chat_id'), 'text' => $text]),
            'timeout' => 5,
        ]]);
        if (@file_get_contents('https://api.telegram.org/bot' . self::conf('telegram_token') . '/sendMessage', false, $context) === false) {
            app_log('Telegram notification failed');
            return false;
        }
        return true;
    }

    /* ---------------- message content ---------------- */

    private static function teamText(string $label, array $lead, string $adminUrl): string
    {
        $out = "New $label on " . SITENAME . "\n\n";
        $out .= "Reference: {$lead['reference']}\nName: {$lead['name']}\nEmail: {$lead['email']}\n";
        foreach ($lead['fields'] as $k => $v) {
            if ($v !== '') $out .= "$k: $v\n";
        }
        return $out . "\nMessage:\n{$lead['message']}\n\nReply to this email to answer {$lead['name']} directly.\nOpen in admin: $adminUrl\n";
    }

    private static function teamHtml(string $label, array $lead, string $adminUrl): string
    {
        $rows = ['Reference' => $lead['reference'], 'Name' => $lead['name'], 'Email' => $lead['email']] + $lead['fields'];
        $table = '';
        foreach ($rows as $k => $v) {
            if ($v === '') continue;
            $value = $k === 'Email' ? '<a href="mailto:' . self::h($v) . '" style="color:#bf2118">' . self::h($v) . '</a>' : self::h($v);
            $table .= '<tr><td style="padding:8px 0;color:#64748b;width:120px;vertical-align:top">' . self::h($k) . '</td>'
                . '<td style="padding:8px 0;color:#0f172a;font-weight:600">' . $value . '</td></tr>';
        }
        $body = '<p style="margin:0 0 4px;font-size:13px;letter-spacing:.08em;text-transform:uppercase;color:#bf2118">New ' . self::h($label) . '</p>'
            . '<h1 style="margin:0 0 20px;font-size:22px;color:#0f172a">' . self::h($lead['name']) . '</h1>'
            . '<table role="presentation" style="width:100%;border-collapse:collapse;font-size:15px">' . $table . '</table>'
            . '<div style="margin:20px 0;padding:16px;border-radius:10px;background:#f6f7fb;color:#0f172a;font-size:15px;line-height:1.6">' . nl2br(self::h($lead['message'])) . '</div>'
            . '<a href="' . self::h($adminUrl) . '" style="display:inline-block;padding:12px 20px;border-radius:999px;background:#0f172a;color:#fff;text-decoration:none;font-weight:600">Open in admin</a>'
            . '<p style="margin:20px 0 0;color:#64748b;font-size:13px">Reply to this email to answer ' . self::h($lead['name']) . ' directly.</p>';
        return self::layout($body);
    }

    private static function receiptText(string $label, array $lead): string
    {
        return "Hi {$lead['name']},\n\nThanks for getting in touch with " . SITENAME . ". We've received your $label"
            . " (reference {$lead['reference']}) and will get back to you soon.\n\nFor reference, here's what you sent:\n\n{$lead['message']}\n\n— " . SITENAME . "\n" . URLROOT . "\n";
    }

    private static function receiptHtml(string $label, array $lead): string
    {
        $body = '<h1 style="margin:0 0 16px;font-size:22px;color:#0f172a">Thanks, ' . self::h($lead['name']) . '</h1>'
            . '<p style="margin:0 0 16px;color:#334155;font-size:15px;line-height:1.6">We\'ve received your ' . self::h($label)
            . ' (reference <strong>' . self::h($lead['reference']) . '</strong>) and will get back to you soon.</p>'
            . '<p style="margin:0 0 8px;color:#64748b;font-size:13px">What you sent:</p>'
            . '<div style="padding:16px;border-radius:10px;background:#f6f7fb;color:#0f172a;font-size:15px;line-height:1.6">' . nl2br(self::h($lead['message'])) . '</div>'
            . '<p style="margin:20px 0 0;color:#64748b;font-size:13px">Simply reply to this email if you want to add anything.</p>';
        return self::layout($body);
    }

    private static function layout(string $body): string
    {
        return '<!doctype html><html><body style="margin:0;padding:24px;background:#eef1f6;font-family:Segoe UI,Helvetica,Arial,sans-serif">'
            . '<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:16px;padding:28px">'
            . '<div style="margin-bottom:20px;font-weight:800;color:#bf2118;letter-spacing:.02em">' . self::h(SITENAME) . '</div>'
            . $body
            . '</div></body></html>';
    }

    /* ---------------- helpers ---------------- */

    private static function recipients(): array
    {
        $list = self::conf('notify_email') !== '' ? self::conf('notify_email') : MY_EMAIL;
        return array_values(array_filter(array_map('trim', explode(',', $list)), fn($a) => PHPMailer::validateAddress($a)));
    }

    private static function fromAddress(): string
    {
        return self::conf('mail_from') !== '' ? self::conf('mail_from') : self::conf('mail_username');
    }

    // Form values are stored HTML-escaped; turn them back into plain text
    private static function decode(array $lead): array
    {
        $d = fn($v) => trim(html_entity_decode((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $lead['fields'] = array_map($d, $lead['fields'] ?? []);
        foreach (['name', 'email', 'reference', 'message'] as $k) {
            $lead[$k] = $d($lead[$k] ?? '');
        }
        // Names, emails and references are single-line values
        foreach (['name', 'email', 'reference'] as $k) {
            $lead[$k] = self::oneLine($lead[$k]);
        }
        return $lead;
    }

    private static function h(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    }

    // Strip line breaks so header values can't be split
    private static function oneLine(string $s): string
    {
        return trim(preg_replace('/[\r\n]+/', ' ', $s));
    }
}
