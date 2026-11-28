<?php
// ERROR REPORTING LOGS | CHECK "PUBLIC" FOLDER FOR ERROR LOGS
error_reporting(E_ALL);
ini_set("display_errors", 0);

function errorHandler($errno, $errstr, $errfile, $errline)
{
   // Respect error_reporting and the @ operator
   if (!(error_reporting() & $errno)) {
      return false;
   }
   $message = "[" . date("Y-m-d H:i:s") . "] Error: [$errno] $errstr ->> $errfile on line $errline";
   // Absolute path, so the log always lands in public/ no matter which script triggered it
   error_log($message . PHP_EOL, 3, dirname(APPROOT) . "/public/error_log.txt");
   // Let PHP's own handling continue (e.g. for @-suppressed calls)
   return false;
}

set_error_handler("errorHandler");
