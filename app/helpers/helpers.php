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

// Escape for HTML output without double-escaping values that were stored escaped
/*
 * Run slow work (sending email, Telegram, backups) after the visitor has their page, so they don't
 * wait for it. Jobs run when the request ends; the response is finished first: fastcgi/LiteSpeed
 * close it directly, and on Apache mod_php the buffered output is sent with Content-Length and
 * "Connection: close" so the browser stops waiting.
 */
function after_response(callable $job): void
{
    if (!isset($GLOBALS['fh_after_response'])) {
        $GLOBALS['fh_after_response'] = [];
        register_shutdown_function('fh_run_after_response');
    }
    $GLOBALS['fh_after_response'][] = $job;
}

function fh_run_after_response(): void
{
    $jobs = $GLOBALS['fh_after_response'] ?? [];
    $GLOBALS['fh_after_response'] = [];
    if (!$jobs) {
        return;
    }
    ignore_user_abort(true);
    @set_time_limit(120);
    if (PHP_SAPI !== 'cli') {
        // Release the session first, or the next page (e.g. after a redirect) waits for it
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        } else {
            $out = '';
            while (ob_get_level() > 0) {
                $out = (string) ob_get_clean() . $out;
            }
            if (!headers_sent() && !ini_get('zlib.output_compression')) {
                header('Content-Length: ' . strlen($out));
                header('Connection: close');
            }
            echo $out;
            flush();
        }
    }
    foreach ($jobs as $job) {
        try {
            $job();
        } catch (Throwable $e) {
            app_log('Background job failed: ' . $e->getMessage());
        }
    }
}

// Nonce for inline <script nonce="..."> tags allowed by the Content Security Policy (config.php)
function csp_nonce(): string
{
    return defined('CSP_NONCE') ? CSP_NONCE : '';
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8', false);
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
 * - A hidden "trap" field that people never see but simple bots fill in. It is hidden with
 *   display:none and has a meaningless per-visitor name, so browser autofill and password
 *   managers (which ignore autocomplete="off") never fill it for real visitors.
 * - The time the form was shown, signed so it can't simply be edited.
 */
function spam_trap_name(): string
{
    return 'fh_' . substr(hash_hmac('sha256', 'trap', csrf_token()), 0, 10);
}

function spam_fields(): void
{
    $ts = time();
    $sig = hash_hmac('sha256', (string) $ts, csrf_token());
    echo '<div class="fh-hp" aria-hidden="true" style="display:none">'
        . '<input type="text" name="' . spam_trap_name() . '" value="" tabindex="-1" autocomplete="off" data-lpignore="true" data-1p-ignore data-form-type="other">'
        . '</div>'
        . '<input type="hidden" name="form_ts" value="' . $ts . '.' . $sig . '">';
}

// Why a submission looks automated ('' when it looks fine)
function spam_reason(array $post, int $minSeconds = 3): string
{
    if (!empty($post[spam_trap_name()])) {
        return 'hidden trap field was filled in';
    }
    $parts = explode('.', (string) ($post['form_ts'] ?? ''), 2);
    if (count($parts) !== 2 || !hash_equals(hash_hmac('sha256', $parts[0], csrf_token()), $parts[1])) {
        return 'form timestamp missing or altered';
    }
    $age = time() - (int) $parts[0];
    if ($age < $minSeconds) {
        return "sent {$age}s after the page loaded";
    }
    if ($age > 86400) {
        return 'form was open for more than a day';
    }
    return '';
}

// Returns true when the submission looks automated
function looksLikeSpam(array $post, int $minSeconds = 3): bool
{
    return spam_reason($post, $minSeconds) !== '';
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

/*
 * EDITABLE CONTENT (see app/config/content.php)
 */

// All saved settings as [key => value], loaded once per request
function settings_all(bool $refresh = false): array
{
    static $cache = null;
    if ($cache === null || $refresh) {
        $cache = [];
        $db = rateLimitDb();
        $db->query('SELECT `key`, `value` FROM `settings`');
        foreach ($db->resultSet() as $row) {
            $cache[$row->key] = $row->value;
        }
    }
    return $cache;
}

// Default value of a setting from the definitions
function setting_default(string $key): string
{
    foreach (fh_site_settings() as $group) {
        if (isset($group['fields'][$key])) {
            return (string) ($group['fields'][$key]['default'] ?? '');
        }
    }
    return '';
}

// A setting's current value: saved value, else its default
function setting(string $key): string
{
    $all = settings_all();
    return array_key_exists($key, $all) ? (string) $all[$key] : setting_default($key);
}

// True when a checkbox setting (e.g. show_faq) is on
function setting_on(string $key): bool
{
    return setting($key) === '1';
}

// Items of a content type as arrays (fields + id/visible/sort_order), in display order
function content_items(string $type, bool $includeHidden = false): array
{
    static $cache = [];
    $cacheKey = $type . ($includeHidden ? ':all' : '');
    if (!isset($cache[$cacheKey])) {
        $db = rateLimitDb();
        $db->query('SELECT * FROM `content_items` WHERE `type` = :t' . ($includeHidden ? '' : ' AND `visible` = 1') . ' ORDER BY `sort_order`, `id`');
        $db->bind(':t', $type);
        $cache[$cacheKey] = array_map(function ($row) {
            $data = json_decode($row->data, true) ?: [];
            return $data + ['id' => (int) $row->id, 'visible' => (int) $row->visible, 'sort_order' => (int) $row->sort_order, 'updated_at' => (string) $row->updated_at];
        }, $db->resultSet());
    }
    return $cache[$cacheKey];
}

// tel: link for a displayed phone number (keeps only digits and a leading +)
function tel_href(string $phone): string
{
    return 'tel:' . preg_replace('/(?!^\+)[^0-9]/', '', trim(html_entity_decode($phone)));
}

// URL for a stored image path (relative to public/assets/img)
function img_url(string $path): string
{
    return URLROOT . '/assets/img/' . ltrim($path, '/');
}

// Bootstrap Icons class from user input; anything unexpected falls back to a safe default
function icon_class(?string $icon, string $fallback = 'bi-circle'): string
{
    $icon = trim((string) $icon);
    if ($icon !== '' && strpos($icon, 'bi-') !== 0) {
        $icon = 'bi-' . $icon;
    }
    return preg_match('/^bi-[a-z0-9-]+$/', $icon) ? $icon : $fallback;
}

/*
 * Save an uploaded image safely: checks it really is an image (PNG, JPEG, WebP or GIF,
 * up to 5 MB), re-encodes it as WebP (max 1600px wide) under public/assets/img/uploads/<folder>/
 * with a random name, and returns the stored path (relative to assets/img).
 * Returns null when no file was sent; throws RuntimeException with a friendly message on bad files.
 */
function save_uploaded_image(string $field, string $folder): ?string
{
    $file = $_FILES[$field] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('The image could not be uploaded. Please try again.');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('The image is too large. The maximum is 5 MB.');
    }
    $info = @getimagesize($file['tmp_name']);
    $loaders = [IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_WEBP => 'imagecreatefromwebp', IMAGETYPE_GIF => 'imagecreatefromgif'];
    if (!$info || !isset($loaders[$info[2]])) {
        throw new RuntimeException('Please upload a PNG, JPG, WebP or GIF image.');
    }
    $src = @$loaders[$info[2]]($file['tmp_name']);
    if (!$src) {
        throw new RuntimeException('That image file appears to be damaged.');
    }
    // Phone photos are often stored sideways with a "rotate me" tag; apply it so they show upright
    if ($info[2] === IMAGETYPE_JPEG) {
        $src = jpeg_apply_orientation($src, jpeg_orientation($file['tmp_name']));
    }

    $w = imagesx($src);
    $h = imagesy($src);
    $nw = min($w, 1600);
    $nh = (int) round($h * $nw / $w);
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    $folder = preg_replace('/[^a-z0-9_-]/', '', strtolower($folder)) ?: 'misc';
    $dir = dirname(APPROOT) . '/public/assets/img/uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('The upload folder could not be created.');
    }
    $name = bin2hex(random_bytes(8)) . '.webp';
    if (!imagewebp($dst, $dir . '/' . $name, 82)) {
        throw new RuntimeException('The image could not be saved.');
    }
    image_make_sizes($dst, $dir . '/' . $name);
    return 'uploads/' . $folder . '/' . $name;
}

// Widths of the smaller copies made of each upload, so phones download less (see responsive_img())
const IMAGE_SIZES = [480, 960];

// Save smaller copies next to an image: photo.webp -> photo-480.webp, photo-960.webp (only sizes smaller than it)
function image_make_sizes($img, string $file): void
{
    $w = imagesx($img);
    $h = imagesy($img);
    foreach (IMAGE_SIZES as $size) {
        if ($w <= $size * 1.15) {
            continue; // barely smaller than the original: not worth a copy
        }
        $sh = (int) round($h * $size / $w);
        $copy = imagecreatetruecolor($size, $sh);
        imagealphablending($copy, false);
        imagesavealpha($copy, true);
        imagecopyresampled($copy, $img, 0, 0, 0, 0, $size, $sh, $w, $h);
        imagewebp($copy, preg_replace('/\.webp$/', "-$size.webp", $file), 80);
        imagedestroy($copy);
    }
}

// Width and height of an image under public/assets/img (cached per request), or null
function image_size(string $path): ?array
{
    static $cache = [];
    if (!array_key_exists($path, $cache)) {
        $file = dirname(APPROOT) . '/public/assets/img/' . ltrim($path, '/');
        $info = (strpos($path, '..') === false && is_file($file)) ? @getimagesize($file) : false;
        $cache[$path] = $info ? [(int) $info[0], (int) $info[1]] : null;
    }
    return $cache[$path];
}

/*
 * <img> for an image under public/assets/img, with its real width/height (no layout jump while
 * loading), smaller copies for phones when they exist (srcset), and lazy loading unless $eager.
 * $sizes tells the browser how wide the image is shown, e.g. '(max-width: 991px) 100vw, 50vw'.
 */
function responsive_img(string $path, string $alt = '', string $class = '', string $sizes = '100vw', bool $eager = false): string
{
    $attrs = ['src' => img_url($path), 'alt' => $alt];
    $dims = image_size($path);
    if ($dims) {
        [$w, $h] = $dims;
        $set = [];
        if (preg_match('/\.webp$/', $path)) {
            foreach (IMAGE_SIZES as $size) {
                $small = preg_replace('/\.webp$/', "-$size.webp", $path);
                if ($size < $w && image_size($small)) {
                    $set[] = img_url($small) . " {$size}w";
                }
            }
        }
        if ($set) {
            $set[] = img_url($path) . " {$w}w";
            $attrs['srcset'] = implode(', ', $set);
            $attrs['sizes'] = $sizes;
        }
        $attrs['width'] = $w;
        $attrs['height'] = $h;
    }
    if ($class !== '') {
        $attrs['class'] = $class;
    }
    $attrs['loading'] = $eager ? 'eager' : 'lazy';
    $attrs['decoding'] = 'async';
    if ($eager) {
        $attrs['fetchpriority'] = 'high';
    }
    $html = '<img';
    foreach ($attrs as $k => $v) {
        $html .= ' ' . $k . '="' . e((string) $v) . '"';
    }
    return $html . '>';
}

// Initials for a placeholder avatar, e.g. "Ada Lovelace" -> "AL"
function initials(string $name): string
{
    $words = preg_split('/\s+/u', trim(html_entity_decode($name, ENT_QUOTES, 'UTF-8'))) ?: [];
    $letters = '';
    foreach (array_slice(array_filter($words), 0, 2) as $w) {
        $letters .= mb_strtoupper(mb_substr($w, 0, 1));
    }
    return $letters !== '' ? $letters : '?';
}

// EXIF orientation (1-8) of a JPEG, read directly so the exif extension isn't needed. 1 = upright.
function jpeg_orientation(string $path): int
{
    $data = @file_get_contents($path, false, null, 0, 131072);
    if ($data === false || substr($data, 0, 2) !== "\xFF\xD8") {
        return 1;
    }
    $pos = 2;
    $len = strlen($data);
    while ($pos + 4 <= $len && $data[$pos] === "\xFF") {
        $marker = ord($data[$pos + 1]);
        $size = unpack('n', substr($data, $pos + 2, 2))[1];
        if ($marker === 0xE1 && substr($data, $pos + 4, 6) === "Exif\0\0") {
            $tiff = $pos + 10;
            $le = substr($data, $tiff, 2) === 'II';
            $u16 = fn($o) => unpack($le ? 'v' : 'n', substr($data, $o, 2) . "\0\0")[1];
            $u32 = fn($o) => unpack($le ? 'V' : 'N', substr($data, $o, 4) . "\0\0\0\0")[1];
            $ifd = $tiff + $u32($tiff + 4);
            $count = $u16($ifd);
            for ($i = 0; $i < $count && $ifd + 14 + $i * 12 <= $len; $i++) {
                $entry = $ifd + 2 + $i * 12;
                if ($u16($entry) === 0x0112) {
                    $value = $u16($entry + 8);
                    return $value >= 1 && $value <= 8 ? $value : 1;
                }
            }
            return 1;
        }
        if ($marker === 0xDA) {
            break; // image data starts; no EXIF block before it
        }
        $pos += 2 + $size;
    }
    return 1;
}

// Rotate/flip a GD image according to an EXIF orientation value
function jpeg_apply_orientation($img, int $orientation)
{
    if (in_array($orientation, [2, 4, 5, 7], true)) {
        imageflip($img, IMG_FLIP_HORIZONTAL);
    }
    $angle = [3 => 180, 4 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90][$orientation] ?? 0;
    if ($angle) {
        $rotated = imagerotate($img, $angle, 0);
        if ($rotated) {
            imagedestroy($img);
            $img = $rotated;
        }
    }
    return $img;
}

// Unhandled enquiries and messages, for the admin sidebar badges (cached per request)
function admin_new_counts(): array
{
    static $counts = null;
    if ($counts === null) {
        $db = rateLimitDb();
        $db->query("SELECT (SELECT COUNT(*) FROM `inquiry` WHERE `status` = 0) AS enquiries, (SELECT COUNT(*) FROM `contact` WHERE `status` = 0) AS messages");
        $row = $db->singleSet();
        $counts = ['enquiries' => (int) $row->enquiries, 'messages' => (int) $row->messages];
    }
    return $counts;
}

// URL-friendly version of a name, e.g. "FBM Stream" -> "fbm-stream"
function slugify(string $text): string
{
    $text = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', html_entity_decode($text)), '-'));
    return $text !== '' ? $text : 'project';
}

// Case study page URL for a portfolio item
function project_url(array $project): string
{
    return URLROOT . '/work/project/' . (int) $project['id'] . '/' . slugify($project['name'] ?? '');
}

// Split text on blank lines into paragraphs
function paragraphs(string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', $text)), 'strlen'));
}

// Write a line to the site's own log (app/logs/error.log)
function app_log(string $message): void
{
    $file = defined('LOG_FILE') ? LOG_FILE : APPROOT . '/logs/error.log';
    @error_log('[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, 3, $file);
}

/*
 * ENCRYPTED SETTINGS (SMTP password, Telegram token)
 * Values are encrypted with AES-256-GCM before they go into the database. The key is
 * APP_KEY from secrets.php if set, otherwise app/config/app_key.php (created automatically,
 * ignored by git). Keep that file when moving servers, or re-enter the secrets afterwards.
 */
function app_key(): string
{
    static $key = null;
    if ($key !== null) {
        return $key;
    }
    if (defined('APP_KEY') && APP_KEY !== '') {
        return $key = hash('sha256', APP_KEY, true);
    }
    $file = APPROOT . '/config/app_key.php';
    if (is_file($file)) {
        $stored = include $file;
        if (is_string($stored) && strlen(base64_decode($stored, true) ?: '') === 32) {
            return $key = base64_decode($stored);
        }
    }
    $raw = random_bytes(32);
    $php = "<?php\n// Encryption key for secrets saved in the admin panel. Keep it private, keep it with the site.\n"
        . "// Losing it means re-entering the SMTP password and Telegram token in the dashboard.\n"
        . 'return ' . var_export(base64_encode($raw), true) . ";\n";
    if (@file_put_contents($file, $php, LOCK_EX) === false) {
        throw new RuntimeException('Could not create app/config/app_key.php. Set APP_KEY in secrets.php instead.');
    }
    @chmod($file, 0600);
    return $key = $raw;
}

function secret_encrypt(string $plain): string
{
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return 'enc:v1:' . base64_encode($iv . $tag . $cipher);
}

// Returns the decrypted value, or '' if it can't be decrypted (e.g. the key changed)
function secret_decrypt(string $stored): string
{
    if (strpos($stored, 'enc:v1:') !== 0) {
        return '';
    }
    $raw = base64_decode(substr($stored, 7), true);
    if ($raw === false || strlen($raw) < 29) {
        return '';
    }
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $plain === false ? '' : $plain;
}

/*
 * Notification settings: the value saved in the dashboard wins; otherwise the constant
 * from secrets.php is used (so existing setups keep working).
 */
function notify_setting(string $key): string
{
    static $map = [
        'mail_host' => 'MAIL_HOST', 'mail_port' => 'MAIL_PORT', 'mail_encryption' => 'MAIL_ENCRYPTION',
        'mail_username' => 'MAIL_USERNAME', 'mail_password' => 'MAIL_PASSWORD', 'mail_from' => 'MAIL_FROM',
        'mail_from_name' => 'MAIL_FROM_NAME', 'notify_email' => 'NOTIFY_EMAIL', 'mail_send_receipt' => 'MAIL_SEND_RECEIPT',
        'telegram_token' => 'TELE_API_TOKEN', 'telegram_chat_id' => 'TELE_CHAT_ID',
    ];
    $all = settings_all();
    if (array_key_exists($key, $all) && $all[$key] !== '') {
        $value = (string) $all[$key];
        return strpos($value, 'enc:v1:') === 0 ? secret_decrypt($value) : $value;
    }
    $const = $map[$key] ?? '';
    if ($const !== '' && defined($const)) {
        $v = constant($const);
        return is_bool($v) ? ($v ? '1' : '0') : (string) $v;
    }
    return '';
}

// Where a notification setting currently comes from: 'dashboard', 'secrets' or ''
function notify_setting_source(string $key): string
{
    $all = settings_all();
    if (array_key_exists($key, $all) && $all[$key] !== '') {
        return 'dashboard';
    }
    return notify_setting($key) !== '' ? 'secrets' : '';
}

/*
 * LEAD PIPELINE
 */
function lead_stages(): array
{
    return [
        'new' => ['label' => 'New', 'class' => 'bg-danger'],
        'contacted' => ['label' => 'Contacted', 'class' => 'bg-primary'],
        'proposal' => ['label' => 'Proposal sent', 'class' => 'bg-warning text-dark'],
        'won' => ['label' => 'Won', 'class' => 'bg-success'],
        'lost' => ['label' => 'Lost', 'class' => 'bg-secondary'],
    ];
}

function stage_badge(?string $stage): string
{
    $stages = lead_stages();
    $s = $stages[$stage] ?? $stages['new'];
    return '<span class="badge rounded-pill ' . $s['class'] . '">' . $s['label'] . '</span>';
}

/*
 * ROLES
 * admin:  everything
 * editor: content, inbox and email, but not admin users or notification settings
 */
function isEditor(): bool
{
    return ($_SESSION['role'] ?? '') === 'editor';
}

// Anyone allowed into the admin panel
function isStaff(): bool
{
    return isAdmin() || isEditor();
}

/*
 * ACTIVITY LOG: who changed what in the admin panel
 */
function log_activity(string $action, string $details = ''): void
{
    try {
        $db = rateLimitDb();
        $db->query('INSERT INTO activity_log (user_email, action, details) VALUES (:u, :a, :d)');
        $db->bind(':u', (string) ($_SESSION['email'] ?? ''));
        $db->bind(':a', mb_substr($action, 0, 255));
        $db->bind(':d', mb_substr($details, 0, 500));
        $db->execute();
    } catch (Throwable $e) {
        app_log('Activity log failed: ' . $e->getMessage());
    }
}

// Link to the Notifications settings for admins; plain text for editors, who can't open that page
function notifications_link(): string
{
    return isAdmin()
        ? '<a href="' . URLROOT . '/admin/site/notifications">Site › Notifications</a>'
        : 'Site › Notifications (ask an administrator)';
}

/*
 * BLOG
 */

// Published posts (visible and dated today or earlier), newest first
function published_posts(int $limit = 0): array
{
    $today = date('Y-m-d');
    $posts = array_values(array_filter(content_items('post'), fn($p) => ($p['date'] ?? '') !== '' && $p['date'] <= $today));
    usort($posts, fn($a, $b) => strcmp($b['date'], $a['date']) ?: $b['id'] <=> $a['id']);
    return $limit ? array_slice($posts, 0, $limit) : $posts;
}

function post_url(array $post): string
{
    return URLROOT . '/blog/post/' . (int) $post['id'] . '/' . slugify($post['title'] ?? 'post');
}

// Rough reading time for an article
function reading_minutes(string $text): int
{
    return max(1, (int) round(str_word_count(strip_tags($text)) / 200));
}

/*
 * Turn article text into HTML. Everything is escaped first; then a few simple formats are
 * applied: blank line = new paragraph, "## " / "### " headings, "- " bullets,
 * **bold** and [text](https://link). Only http(s) links are allowed.
 */
function render_article(string $text): string
{
    $inline = function (string $line): string {
        $html = e($line);
        $html = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $html);
        return preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', function ($m) {
            // $m[2] is already escaped by e() above
            return '<a href="' . $m[2] . '" target="_blank" rel="noopener nofollow">' . $m[1] . '</a>';
        }, $html);
    };

    $out = '';
    $blocks = preg_split('/\R\s*\R/', trim(str_replace("\r\n", "\n", $text)));
    foreach ($blocks as $block) {
        $lines = array_values(array_filter(array_map('rtrim', explode("\n", trim($block))), 'strlen'));
        if (!$lines) {
            continue;
        }
        // A block can mix a heading line with following text or bullets
        $para = [];
        $list = [];
        $flush = function () use (&$para, &$list, &$out, $inline) {
            if ($para) {
                $out .= '<p>' . implode('<br>', array_map($inline, $para)) . '</p>';
                $para = [];
            }
            if ($list) {
                $out .= '<ul>' . implode('', array_map(fn($l) => '<li>' . $inline($l) . '</li>', $list)) . '</ul>';
                $list = [];
            }
        };
        foreach ($lines as $line) {
            if (preg_match('/^(#{2,3})\s+(.+)$/', $line, $m)) {
                $flush();
                $tag = strlen($m[1]) === 2 ? 'h2' : 'h3';
                $out .= "<$tag>" . $inline($m[2]) . "</$tag>";
            } elseif (preg_match('/^[-*]\s+(.+)$/', $line, $m)) {
                if ($para) {
                    $flush();
                }
                $list[] = $m[1];
            } else {
                if ($list) {
                    $flush();
                }
                $para[] = $line;
            }
        }
        $flush();
    }
    return $out;
}

/* ---------------- Lead source tracking ---------------- */

/*
 * Remember where a visitor came from (kept in their session, no extra cookie), so enquiries
 * and messages can show it: UTM tags from campaign links win; otherwise the referring site;
 * otherwise "Direct". The first source is kept for the visit, unless a new campaign link is used.
 * Called once per request from bootstrap.php.
 */
function lead_source_capture(): void
{
    if (PHP_SAPI === 'cli' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $path = trim((string) ($_GET['url'] ?? ''), '/');
    if (preg_match('#^(admin|users|health|seo|robots|sitemap)\b#i', $path)) {
        return;
    }

    $clean = fn($v, $max) => mb_substr(trim(preg_replace('/[^\p{L}\p{N} _.\-+\/|:@]/u', '', (string) $v)), 0, $max);
    $utm = [
        'source' => $clean($_GET['utm_source'] ?? '', 100),
        'medium' => $clean($_GET['utm_medium'] ?? '', 100),
        'campaign' => $clean($_GET['utm_campaign'] ?? '', 150),
    ];
    $hasUtm = $utm['source'] !== '' || $utm['campaign'] !== '';
    if (!empty($_SESSION['lead_src']) && !$hasUtm) {
        return;
    }

    // Referring site: host only (paths and search terms can hold personal data)
    $refHost = strtolower((string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST));
    $refHost = preg_replace('/[^a-z0-9.-]/', '', $refHost);
    $ownHost = strtolower((string) parse_url(URLROOT, PHP_URL_HOST));
    if ($refHost === $ownHost || $refHost === 'www.' . $ownHost || 'www.' . $refHost === $ownHost) {
        $refHost = '';
    }

    if ($hasUtm) {
        $source = $utm['source'] !== '' ? lead_source_name($utm['source']) : ($refHost !== '' ? lead_source_classify($refHost)[0] : 'Campaign');
        $medium = $utm['medium'] !== '' ? $utm['medium'] : 'campaign';
    } elseif ($refHost !== '') {
        [$source, $medium] = lead_source_classify($refHost);
    } else {
        $source = 'Direct';
        $medium = 'none';
    }

    $_SESSION['lead_src'] = [
        'source' => $source,
        'medium' => $medium,
        'campaign' => $utm['campaign'],
        'referrer' => mb_substr($refHost, 0, 255),
        'landing' => mb_substr('/' . preg_replace('#[^A-Za-z0-9/_.-]#', '', $path), 0, 255),
    ];
}

// Friendly name and medium for a referring site, e.g. "www.google.com.ng" -> ['Google', 'organic']
function lead_source_classify(string $host): array
{
    $known = [
        '/(^|\.)google\./' => ['Google', 'organic'],
        '/(^|\.)bing\.com$/' => ['Bing', 'organic'],
        '/(^|\.)duckduckgo\.com$/' => ['DuckDuckGo', 'organic'],
        '/(^|\.)yahoo\./' => ['Yahoo', 'organic'],
        '/(^|\.)(chatgpt\.com|openai\.com)$/' => ['ChatGPT', 'ai'],
        '/(^|\.)perplexity\.ai$/' => ['Perplexity', 'ai'],
        '/(^|\.)(linkedin\.com|lnkd\.in)$/' => ['LinkedIn', 'social'],
        '/(^|\.)(facebook\.com|fb\.com|fb\.me)$/' => ['Facebook', 'social'],
        '/(^|\.)instagram\.com$/' => ['Instagram', 'social'],
        '/(^|\.)(t\.co|twitter\.com|x\.com)$/' => ['X (Twitter)', 'social'],
        '/(^|\.)(whatsapp\.com|wa\.me)$/' => ['WhatsApp', 'social'],
        '/(^|\.)(youtube\.com|youtu\.be)$/' => ['YouTube', 'social'],
        '/(^|\.)tiktok\.com$/' => ['TikTok', 'social'],
        '/(^|\.)github\.com$/' => ['GitHub', 'referral'],
    ];
    foreach ($known as $pattern => $result) {
        if (preg_match($pattern, $host)) {
            return $result;
        }
    }
    return [preg_replace('/^www\./', '', $host), 'referral'];
}

// One spelling per well-known source, so "linkedin" from a campaign tag and a LinkedIn referral group together
function lead_source_name(string $utmSource): string
{
    $key = strtolower(preg_replace('/[^a-z0-9]/i', '', $utmSource));
    $names = [
        'google' => 'Google', 'bing' => 'Bing', 'linkedin' => 'LinkedIn', 'facebook' => 'Facebook', 'fb' => 'Facebook',
        'instagram' => 'Instagram', 'ig' => 'Instagram', 'twitter' => 'X (Twitter)', 'x' => 'X (Twitter)',
        'whatsapp' => 'WhatsApp', 'wa' => 'WhatsApp', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'chatgpt' => 'ChatGPT',
        'email' => 'Email', 'newsletter' => 'Newsletter',
    ];
    return $names[$key] ?? $utmSource;
}

// Source details for a new enquiry/message, as columns => values
function lead_source(): array
{
    $s = $_SESSION['lead_src'] ?? [];
    return [
        'source' => (string) ($s['source'] ?? 'Unknown'),
        'medium' => (string) ($s['medium'] ?? ''),
        'campaign' => (string) ($s['campaign'] ?? ''),
        'referrer' => (string) ($s['referrer'] ?? ''),
        'landing' => (string) ($s['landing'] ?? ''),
    ];
}

// One-line description of where a lead came from, e.g. "Google · organic" or "newsletter · email · black-friday"
function lead_source_text(object $row): string
{
    $source = trim((string) ($row->source ?? ''));
    if ($source === '') {
        return 'Not recorded';
    }
    $parts = [$source];
    $medium = trim((string) ($row->medium ?? ''));
    if ($medium !== '' && $medium !== 'none') {
        $parts[] = $medium;
    }
    if (trim((string) ($row->campaign ?? '')) !== '') {
        $parts[] = $row->campaign;
    }
    return implode(' · ', $parts);
}

/* ---------------- Search engines and link previews ---------------- */

// Plain one-line text from stored content (entities decoded, tags and extra spaces removed), cut at a word
function plain_text(string $text, int $max = 0): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
    if ($max && mb_strlen($text) > $max) {
        $cut = mb_substr($text, 0, $max - 1);
        $space = mb_strrpos($cut, ' ');
        $text = rtrim($space > $max * 0.6 ? mb_substr($cut, 0, $space) : $cut, ' ,.;:-') . '…';
    }
    return $text;
}

/*
 * Everything head.php needs for search engines and link previews. Controllers may pass in $data:
 *   description, share_image, og_type ('article'), published (ISO date), canonical (path, may include ?page=N),
 *   noindex (true), schema (list of extra structured-data objects)
 */
function page_meta(array $data): array
{
    $path = trim(preg_replace('#[^A-Za-z0-9/_.-]#', '', (string) ($_GET['url'] ?? '')), '/');
    $canonical = isset($data['canonical']) ? ltrim((string) $data['canonical'], '/') : $path;

    return [
        'description' => plain_text(($data['description'] ?? '') !== '' ? $data['description'] : setting('seo_description'), 160),
        'url' => URLROOT . '/' . $canonical,
        'image' => img_url(!empty($data['share_image']) ? $data['share_image'] : setting('seo_share_image')),
        'type' => $data['og_type'] ?? 'website',
        // Sign-in pages, old template pages and error pages stay out of search results
        'noindex' => !empty($data['noindex']) || preg_match('#^(users|pages)(/|$)#i', $path) || http_response_code() >= 400,
        'schema' => $data['schema'] ?? [],
    ];
}

// Structured data: the company (name, logo, contact details, social profiles)
function schema_organization(): array
{
    $org = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        '@id' => URLROOT . '/#organization',
        'name' => SITENAME,
        'url' => URLROOT . '/',
        'logo' => img_url('logo/fabhub-logo-1.png'),
        'description' => plain_text(setting('seo_description')),
    ];
    $email = plain_text(setting('contact_email'));
    $phone = plain_text(setting('contact_phone'));
    $address = plain_text(setting('contact_address'));
    if ($email !== '') $org['email'] = $email;
    if ($phone !== '') $org['telephone'] = $phone;
    if ($address !== '') {
        $org['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $address, 'addressCountry' => 'NG'];
    }
    if ($email !== '' || $phone !== '') {
        $org['contactPoint'] = array_filter(['@type' => 'ContactPoint', 'contactType' => 'sales', 'email' => $email, 'telephone' => $phone, 'areaServed' => 'Worldwide']);
    }
    $social = array_values(array_filter(array_map(fn($k) => plain_text(setting($k)), ['social_linkedin', 'social_x', 'social_facebook', 'social_instagram'])));
    if ($social) $org['sameAs'] = $social;
    return $org;
}

// Structured data: the website itself
function schema_website(): array
{
    return ['@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => URLROOT . '/#website', 'name' => SITENAME, 'url' => URLROOT . '/', 'publisher' => ['@id' => URLROOT . '/#organization']];
}

// Structured data: the FAQ section (only when it is shown on the page)
function schema_faq(): ?array
{
    $faqs = setting_on('show_faq') ? content_items('faq') : [];
    if (!$faqs) {
        return null;
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn($f) => [
            '@type' => 'Question',
            'name' => plain_text($f['question'] ?? ''),
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => plain_text($f['answer'] ?? '')],
        ], $faqs),
    ];
}

// Structured data: breadcrumb trail, e.g. [['Home', ''], ['Insights', 'blog'], ['Post title', 'blog/post/1/x']]
function schema_breadcrumbs(array $trail): array
{
    $items = [];
    foreach (array_values($trail) as $i => [$name, $path]) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => plain_text($name), 'item' => URLROOT . '/' . ltrim($path, '/')];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

// Structured data: one blog post
function schema_post(array $post): array
{
    $url = post_url($post);
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => plain_text($post['title'] ?? '', 110),
        'description' => plain_text($post['excerpt'] ?? ''),
        'datePublished' => ($post['date'] ?? date('Y-m-d')) . 'T09:00:00' . date('P'),
        'dateModified' => !empty($post['updated_at']) ? date('c', strtotime($post['updated_at'])) : ($post['date'] ?? date('Y-m-d')) . 'T09:00:00' . date('P'),
        'mainEntityOfPage' => $url,
        'url' => $url,
        'author' => plain_text($post['author'] ?? '') !== ''
            ? ['@type' => 'Person', 'name' => plain_text($post['author'])]
            : ['@id' => URLROOT . '/#organization'],
        'publisher' => ['@id' => URLROOT . '/#organization'],
        'image' => img_url(!empty($post['cover']) ? $post['cover'] : setting('seo_share_image')),
        'wordCount' => str_word_count(plain_text($post['body'] ?? '')),
    ];
    if (!empty($post['tags'])) {
        $schema['keywords'] = implode(', ', array_map('plain_text', (array) $post['tags']));
    }
    return $schema;
}
