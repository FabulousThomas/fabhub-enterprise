<?php
/*
 * Make the smaller copies (480 and 960 pixels wide) for images uploaded before responsive images
 * were added. New uploads get them automatically. Safe to run more than once.
 *   php app/cli/image_sizes.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/bootstrap.php';

$root = dirname(APPROOT) . '/public/assets/img/uploads';
$made = 0;
$checked = 0;
if (is_dir($root)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        $path = $file->getPathname();
        if (!preg_match('/\.webp$/', $path) || preg_match('/-(' . implode('|', IMAGE_SIZES) . ')\.webp$/', $path)) {
            continue;
        }
        $checked++;
        $missing = array_filter(IMAGE_SIZES, fn($s) => !is_file(preg_replace('/\.webp$/', "-$s.webp", $path)));
        if (!$missing) {
            continue;
        }
        $img = @imagecreatefromwebp($path);
        if (!$img) {
            echo 'Skipped (unreadable): ' . $path . PHP_EOL;
            continue;
        }
        $before = count(glob(preg_replace('/\.webp$/', '-*.webp', $path)));
        image_make_sizes($img, $path);
        $made += count(glob(preg_replace('/\.webp$/', '-*.webp', $path))) - $before;
        imagedestroy($img);
    }
}
echo "Checked $checked images, made $made smaller copies." . PHP_EOL;
