<?php

// session_start();

/**
 * This function is used to display flash messages
 *
 * @param string $name The name of the flash message
 * @param string $message The message to be displayed
 * @param string $class The CSS class of the message box
 */
function flashMsg(string $name = '', string $message = '', string $class = 'alert alert-success'): void
{
    if (!empty($name)) {
        if (!empty($message) && empty($_SESSION[$name])) {
            if (!empty($_SESSION[$name])) {
                unset($_SESSION[$name]);
            }

            if (!empty($_SESSION[$name . '_class'])) {
                unset($_SESSION[$name . '_class']);
            }

            $_SESSION[$name] = $message;
            $_SESSION[$name . '_class'] = $class;
        } elseif (empty($message) && !empty($_SESSION[$name])) {
            $class = !empty($_SESSION[$name . '_class']) ? $_SESSION[$name . '_class'] : '';
            echo '<div class="' . $class . '" id="msg-flash">' . $_SESSION[$name] . '</div>';
            unset($_SESSION[$name]);
            unset($_SESSION[$name . '_class']);
        }
    }
}

// ALERT MESSAGE
function alert($type = NULL, $message = NULL, $textColor = 'dark')
{
    // Queue the toast; renderAlerts() prints it inside <body>. Printing here would put
    // markup before <!DOCTYPE html> (callers run before the view) and break the layout.
    $GLOBALS['fh_alerts'][] = <<<alert
        <div class="toast fade show" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header d-flex justify-content-between align-items-center">
                <strong class="mr-auto">$type</strong>
                <div>
                    <small class="text-muted">Just Now</small>
                    <button type="button" class="ml-2 mb-1 btn-close shadow-none" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
            <div class="toast-body text-$textColor">
                $message
            </div>
        </div>
   alert;
}

// Print queued toasts (call once, inside <body>, e.g. in the footer)
function renderAlerts(): void
{
    if (empty($GLOBALS['fh_alerts'])) {
        return;
    }
    echo '<div class="toast-container p-3" style="position:fixed;top:84px;right:0;z-index:1090">'
        . implode('', $GLOBALS['fh_alerts']) . '</div>';
    $GLOBALS['fh_alerts'] = [];
}

// Queue a toast to show on the next page (use before redirect())
function flashToast(string $title, string $message, string $color = 'dark'): void
{
    $_SESSION['flash_toast'] = [$title, $message, $color];
}

// Show and clear a queued toast
function showFlashToast(): void
{
    if (!empty($_SESSION['flash_toast'])) {
        [$title, $message, $color] = $_SESSION['flash_toast'];
        unset($_SESSION['flash_toast']);
        alert(htmlspecialchars($title), htmlspecialchars($message), $color);
    }
    renderAlerts();
}

/**
 * Check if the user is logged in
 *
 * @return bool true if the user is logged in, false otherwise
 */
function isLoggedInUser(): bool
{
    if (isset($_SESSION['email'])) {
        return true;
    }

    return false;
}

function isUser()
{
    if (isset($_SESSION['role']) && $_SESSION['role'] == 'customer') {
        return true; // Ensure a return value after redirect
    } else {
        return false;
    }
}

function isAdmin()
{
    if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
        return true; // Ensure a return value after redirect
    } else {
        return false;
    }
}

function ifNot($condition, $redirectTo)
{
    if (!$condition) {
        redirect($redirectTo);
        return true;
    }
    return false;
}

// Checks if user is logged in
function isLoggedIn()
{
    if (isset($_SESSION['userid'])) {
        return true;
    } else {
        return false;
    }
}

/**
 * This function is used to redirect the user to a specific page
 *
 * @param string $page The page to be redirected to
 */
function redirect(string $page): void
{
    header("Location: " . URLROOT . "/" . $page);
    // Stop here, otherwise the rest of the page (e.g. a protected admin view) is still sent
    exit;
}

/**
 * This function is used to filter user input data
 *
 * @param array $type The input data to be filtered
 * @return array The filtered input data
 */
function filteration(array $type): array
{
    foreach ($type as $key => $value) {
        // Trim leading and trailing spaces
        $value = trim($value);
        // Remove backslashes
        $value = stripslashes($value);
        // Remove HTML tags
        $value = strip_tags($value);
        // Encode special characters in a string
        $value = htmlspecialchars($value);
        // Assign the filtered value back to the original array
        $type[$key] = $value;
    }
    return $type;
}

/**
 * This function is used to upload an image
 *
 * @param string $img_name The name of the image input field
 * @param string $path The path where the image should be uploaded
 * @return string The name of the uploaded image
 */
function imageUpload(string $img_name, string $path)
{
    $ext = pathinfo($_FILES[$img_name]['name'], PATHINFO_EXTENSION);
    $image = 'P-' . random_int(1111111, 9999999) . '.' . $ext;

    // Filesystem path for saving the file
    $fsPath = dirname(APPROOT) . '/public/assets/images/' . trim($path, '/\\') . '/';

    // URL path for storing in database
    $urlPath = '/assets/images/' . trim($path, '/') . '/' . $image;

    // Create directory if it doesn't exist
    if (!is_dir($fsPath)) {
        @mkdir($fsPath, 0777, true);
    }

    if (move_uploaded_file($_FILES[$img_name]['tmp_name'], $fsPath . $image)) {
        return $urlPath;
    } else {
        error_log('Upload error: ' . print_r(error_get_last(), true));
        alert('message', 'Image Upload Error');
        return null;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_input(): void
{
    $t = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    echo '<input type="hidden" name="csrf_token" value="' . $t . '">';
}

function csrf_verify($token): bool
{
    if (!is_string($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function isUrl($value)
{
    return $_SERVER['REQUEST_URI'] === $value;
}

// die($_SERVER['REQUEST_URI']);

// PHP code to extract IP 
/*
 * SPAM PROTECTION for public forms
 * A hidden "trap" field that people never see (bots fill every field) plus the time the
 * form was shown, signed so it can't simply be edited.
 */
function spam_fields(): void
{
    $ts = time();
    $sig = hash_hmac('sha256', (string) $ts, csrf_token());
    echo '<div class="fh-hp" aria-hidden="true">'
        . '<label>Leave this field empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>'
        . '</div>'
        . '<input type="hidden" name="form_ts" value="' . $ts . '.' . $sig . '">';
}

// Returns true when the submission looks automated
function looksLikeSpam(array $post, int $minSeconds = 3): bool
{
    if (!empty($post['website'])) {
        return true; // trap field filled in
    }
    $parts = explode('.', (string) ($post['form_ts'] ?? ''), 2);
    if (count($parts) !== 2 || !hash_equals(hash_hmac('sha256', $parts[0], csrf_token()), $parts[1])) {
        return true; // missing or tampered timestamp
    }
    $age = time() - (int) $parts[0];
    return $age < $minSeconds || $age > 86400; // sent too fast, or form left open over a day
}

/*
 * RATE LIMITING
 * Counts events per key (e.g. "login-ip:1.2.3.4") inside a time window, stored in the
 * rate_limits table so limits hold across sessions and browsers.
 */

// The connecting IP. Unlike getVisitorIpAddress() this ignores client-supplied headers,
// which anyone can fake to dodge a limit.
function clientIp(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function rateLimitDb(): MySQL
{
    static $db = null;
    return $db ??= new MySQL;
}

// How many events are recorded for $key in the current window
function rateLimitCount(string $key): int
{
    $db = rateLimitDb();
    $db->query('SELECT hits, reset_at FROM rate_limits WHERE `key` = :k');
    $db->bind(':k', hash('sha256', $key));
    $row = $db->singleSet();
    return ($row && $row->reset_at > time()) ? (int) $row->hits : 0;
}

// Seconds until the window for $key resets (0 if no active window)
function rateLimitRetryAfter(string $key): int
{
    $db = rateLimitDb();
    $db->query('SELECT reset_at FROM rate_limits WHERE `key` = :k');
    $db->bind(':k', hash('sha256', $key));
    $row = $db->singleSet();
    return $row ? max(0, (int) $row->reset_at - time()) : 0;
}

// Record one event for $key; a new window starts when the old one has expired
function rateLimitHit(string $key, int $windowSeconds): void
{
    $db = rateLimitDb();
    $db->query('INSERT INTO rate_limits (`key`, hits, reset_at) VALUES (:k, 1, :reset)
        ON DUPLICATE KEY UPDATE
            hits = IF(reset_at <= :now, 1, hits + 1),
            reset_at = IF(reset_at <= :now2, :reset2, reset_at)');
    $now = time();
    $db->bind(':k', hash('sha256', $key));
    $db->bind(':reset', $now + $windowSeconds);
    $db->bind(':reset2', $now + $windowSeconds);
    $db->bind(':now', $now);
    $db->bind(':now2', $now);
    $db->execute();
}

function rateLimitClear(string $key): void
{
    $db = rateLimitDb();
    $db->query('DELETE FROM rate_limits WHERE `key` = :k');
    $db->bind(':k', hash('sha256', $key));
    $db->execute();
}

// Human-friendly "N minutes" for lockout messages
function minutesText(int $seconds): string
{
    $m = max(1, (int) ceil($seconds / 60));
    return $m . ($m === 1 ? ' minute' : ' minutes');
}

function getVisitorIpAddress()
{
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } else if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

function random_num($length)
{
    $number = "";
    $len = rand($length, $length);

    for ($i = 0; $i < $len; $i++) {
        $number .= rand(2, 9);
    }
    return $number;
}
