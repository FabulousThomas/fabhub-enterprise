<?php
// ERROR REPORTING | errors are logged to app/logs/error.log (outside the public web root)
error_reporting(E_ALL);
ini_set("display_errors", 0);

define("LOG_FILE", APPROOT . "/logs/error.log");

function errorHandler($errno, $errstr, $errfile, $errline)
{
   // Respect error_reporting and the @ operator
   if (!(error_reporting() & $errno)) {
      return false;
   }
   $message = "[" . date("Y-m-d H:i:s") . "] Error: [$errno] $errstr ->> $errfile on line $errline";
   error_log($message . PHP_EOL, 3, LOG_FILE);
   // Let PHP's own handling continue (e.g. for @-suppressed calls)
   return false;
}

set_error_handler("errorHandler");
