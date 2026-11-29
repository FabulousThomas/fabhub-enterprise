<?php
// Load config file
require_once 'config/config.php';
// Load helpers
require_once 'helpers/helpers.php';
require_once 'config/error_config.php';
// Composer packages (PHPMailer)
if (file_exists(dirname(__DIR__) . '/vendor/autoload.php')) {
   require_once dirname(__DIR__) . '/vendor/autoload.php';
}
// Auto Load Classes from app/libraries (plain class names only; namespaced
// classes belong to Composer packages)
spl_autoload_register(function ($className) {
   $file = __DIR__ . '/libraries/' . $className . '.php';
   if (strpos($className, '\\') === false && is_file($file)) {
      require_once $file;
   }
});

// Remember where this visitor came from (shown with their enquiry or message)
lead_source_capture();
