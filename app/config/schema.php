<?php
/*
 * DATABASE SCHEMA
 * Creates the database and tables if they don't exist. Safe to run more than once.
 * Called from config.php only when app/logs/schema-v{SCHEMA_VERSION} is missing.
 * To add a table or column: add it here, then bump SCHEMA_VERSION in config.php.
 * Works on MySQL 5.7/8 and MariaDB (CI checks both): use DATETIME, not DATE, for CURRENT_TIMESTAMP defaults.
 */
function fh_run_schema(): bool
{
   $conn = @mysqli_connect(DB_HOST, DB_USER, DB_PASS);
   if (!$conn) {
      error_log('Database connection failed during setup');
      die('Unable to connect to the database.');
   }

   if (!$conn->query('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '`')) {
      return false;
   }
   $conn->select_db(DB_NAME);

   $conn->query('CREATE TABLE IF NOT EXISTS `users` ( 
      `id` INT NOT NULL AUTO_INCREMENT, 
      `name` VARCHAR(255) NOT NULL, 
      `username` VARCHAR(255) NOT NULL, 
      `email` VARCHAR(255) NOT NULL, 
      `role` VARCHAR(50) NOT NULL DEFAULT "customer", 
      `password` VARCHAR(255) NOT NULL, 
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, 
      PRIMARY KEY (`id`)) ENGINE = InnoDB;');

   // INQUIRY QUERY
   $conn->query("CREATE TABLE IF NOT EXISTS `inquiry` (
      `id` INT NOT NULL AUTO_INCREMENT , 
      `name` VARCHAR(250) NOT NULL , 
      `email` VARCHAR(250) NOT NULL , 
      `phone` VARCHAR(25) NOT NULL , 
      `category` TEXT NOT NULL , 
      `status` INT NOT NULL DEFAULT '0', 
      `invoice` VARCHAR(20) NOT NULL , 
      `date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , 
      `message` TEXT NOT NULL , 
      PRIMARY KEY (`id`)) ENGINE = InnoDB;");

   // CONTACT QUERY
   $conn->query("CREATE TABLE IF NOT EXISTS `contact` (
      `id` INT NOT NULL AUTO_INCREMENT , 
      `name` VARCHAR(250) NOT NULL , 
      `email` VARCHAR(250) NOT NULL , 
      `subject` TEXT NULL , 
      `message` TEXT NOT NULL , 
      `status` INT NOT NULL DEFAULT '0' , 
      `invoice` VARCHAR(20) NOT NULL , 
      `date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP , 
      PRIMARY KEY (`id`)) ENGINE = InnoDB;");

   $conn->query("CREATE TABLE IF NOT EXISTS `settings` (
      `id` INT NOT NULL AUTO_INCREMENT,
      `key` VARCHAR(50) NOT NULL,
      `value` VARCHAR(500) NOT NULL,
      `group` VARCHAR(500) NOT NULL,
      `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)) ENGINE = InnoDB;");

   $conn->query("CREATE TABLE IF NOT EXISTS `portfolio` (
      `id` INT NOT NULL AUTO_INCREMENT,
      `project` VARCHAR(50) NOT NULL,
      `link` VARCHAR(100) NULL,
      `info` VARCHAR(200) NULL,
      `image` VARCHAR(100) NULL,
      `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`)) ENGINE = InnoDB;");

   // RATE LIMITS (login lockout, form spam limits)
   $conn->query("CREATE TABLE IF NOT EXISTS `rate_limits` (
      `key` CHAR(64) NOT NULL,
      `hits` INT NOT NULL DEFAULT 0,
      `reset_at` INT NOT NULL,
      PRIMARY KEY (`key`)) ENGINE = InnoDB;");

   // Settings values can be long (e.g. the About story); older installs had VARCHAR(500)
   $conn->query("ALTER TABLE `settings` MODIFY `value` TEXT NOT NULL, MODIFY `group` VARCHAR(100) NOT NULL");

   // Quote form: budget and timeline (added in schema 5). Checked first so it works on MySQL and MariaDB.
   foreach (['budget' => "VARCHAR(100) NOT NULL DEFAULT ''", 'timeline' => "VARCHAR(100) NOT NULL DEFAULT ''"] as $col => $type) {
      $check = $conn->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
      $table = 'inquiry';
      $db = DB_NAME;
      $check->bind_param('sss', $db, $table, $col);
      $check->execute();
      $check->bind_result($exists);
      $check->fetch();
      $check->close();
      if (!$exists) {
         $conn->query("ALTER TABLE `inquiry` ADD `$col` $type");
      }
   }

   // EMAILS SENT FROM THE ADMIN PANEL (replies to enquiries/messages, and new emails)
   // item_type is 'enquiries' or 'messages' for replies, '' for emails composed from scratch.
   $conn->query("CREATE TABLE IF NOT EXISTS `sent_emails` (
      `id` INT NOT NULL AUTO_INCREMENT,
      `item_type` VARCHAR(20) NOT NULL DEFAULT '',
      `item_id` INT NOT NULL DEFAULT 0,
      `to_email` VARCHAR(255) NOT NULL,
      `to_name` VARCHAR(255) NOT NULL DEFAULT '',
      `subject` VARCHAR(255) NOT NULL,
      `body` TEXT NOT NULL,
      `sent_by` VARCHAR(255) NOT NULL DEFAULT '',
      `status` VARCHAR(10) NOT NULL DEFAULT 'sent',
      `error` VARCHAR(500) NOT NULL DEFAULT '',
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `item` (`item_type`, `item_id`)) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;");

   // LEAD PIPELINE (schema 7): a stage per enquiry/message, plus internal notes
   foreach (['inquiry', 'contact'] as $table) {
      if (fh_add_column($conn, $table, 'stage', "VARCHAR(20) NOT NULL DEFAULT 'new'")) {
         // Items already marked handled start at "contacted"
         $conn->query("UPDATE `$table` SET `stage` = 'contacted' WHERE `status` = 1");
      }
   }
   $conn->query("CREATE TABLE IF NOT EXISTS `lead_notes` (
      `id` INT NOT NULL AUTO_INCREMENT,
      `item_type` VARCHAR(20) NOT NULL,
      `item_id` INT NOT NULL,
      `note` TEXT NOT NULL,
      `author` VARCHAR(255) NOT NULL DEFAULT '',
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `item` (`item_type`, `item_id`)) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;");

   // ACTIVITY LOG (schema 7): who changed what in the admin panel
   $conn->query("CREATE TABLE IF NOT EXISTS `activity_log` (
      `id` INT NOT NULL AUTO_INCREMENT,
      `user_email` VARCHAR(255) NOT NULL DEFAULT '',
      `action` VARCHAR(255) NOT NULL,
      `details` VARCHAR(500) NOT NULL DEFAULT '',
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `created` (`created_at`)) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;");

   // TWO-STEP LOGIN (schema 8): authenticator-app secret (encrypted), hashed recovery codes,
   // and the last code's time step so a code can't be used twice
   fh_add_column($conn, 'users', 'totp_secret', "VARCHAR(255) NOT NULL DEFAULT ''");
   fh_add_column($conn, 'users', 'totp_recovery', "TEXT NULL");
   fh_add_column($conn, 'users', 'totp_last', "BIGINT NOT NULL DEFAULT 0");

   // PASSWORD RESET LINKS (schema 8): only a hash of each token is stored
   $conn->query("CREATE TABLE IF NOT EXISTS `password_resets` (
      `id` INT NOT NULL AUTO_INCREMENT,
      `user_id` INT NOT NULL,
      `token_hash` CHAR(64) NOT NULL,
      `expires_at` DATETIME NOT NULL,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `token` (`token_hash`),
      KEY `user` (`user_id`)) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;");

   // LEAD SOURCE (schema 9): where each enquiry/message came from (see lead_source_capture())
   foreach (['inquiry', 'contact'] as $table) {
      fh_add_column($conn, $table, 'source', "VARCHAR(100) NOT NULL DEFAULT ''");
      fh_add_column($conn, $table, 'medium', "VARCHAR(100) NOT NULL DEFAULT ''");
      fh_add_column($conn, $table, 'campaign', "VARCHAR(150) NOT NULL DEFAULT ''");
      fh_add_column($conn, $table, 'referrer', "VARCHAR(255) NOT NULL DEFAULT ''");
      fh_add_column($conn, $table, 'landing', "VARCHAR(255) NOT NULL DEFAULT ''");
   }

   // SIGN-OUT EVERYWHERE (schema 10): bumped on password change/reset; sessions with an older number end
   fh_add_column($conn, 'users', 'session_version', "INT NOT NULL DEFAULT 0");

   // EDITABLE CONTENT (portfolio, FAQ, services, ...). `data` holds the item's fields as JSON.
   $conn->query("CREATE TABLE IF NOT EXISTS `content_items` (
      `id` INT NOT NULL AUTO_INCREMENT,
      `type` VARCHAR(30) NOT NULL,
      `sort_order` INT NOT NULL DEFAULT 0,
      `visible` TINYINT(1) NOT NULL DEFAULT 1,
      `data` TEXT NOT NULL,
      `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `type_order` (`type`, `sort_order`)) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;");

   // Seed each content type with its starting content, only if it has no items yet
   $conn->set_charset('utf8mb4');
   foreach (fh_content_types() as $type => $def) {
      $stmt = $conn->prepare('SELECT COUNT(*) FROM `content_items` WHERE `type` = ?');
      $stmt->bind_param('s', $type);
      $stmt->execute();
      $stmt->bind_result($count);
      $stmt->fetch();
      $stmt->close();
      if ($count > 0) {
         continue;
      }
      $insert = $conn->prepare('INSERT INTO `content_items` (`type`, `sort_order`, `data`) VALUES (?, ?, ?)');
      foreach (($def['seed'] ?? []) as $i => $item) {
         $order = $i + 1;
         $json = json_encode($item, JSON_UNESCAPED_UNICODE);
         $insert->bind_param('sis', $type, $order, $json);
         $insert->execute();
      }
      $insert->close();
   }

   $conn->close();
   return true;
}

// Add a column if it doesn't exist yet (works on MySQL and MariaDB). Returns true if it was added.
function fh_add_column(mysqli $conn, string $table, string $column, string $definition): bool
{
   $check = $conn->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
   $db = DB_NAME;
   $check->bind_param('sss', $db, $table, $column);
   $check->execute();
   $check->bind_result($exists);
   $check->fetch();
   $check->close();
   if ($exists) {
      return false;
   }
   return (bool) $conn->query("ALTER TABLE `$table` ADD `$column` $definition");
}
