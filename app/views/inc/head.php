<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title><?= !empty($data['title']) ? $data['title'] . ' | ' : '' ?><?= SITENAME ?></title>
  <meta name="description" content="<?= SITENAME ?> builds AI, machine learning, cloud and web solutions for growing businesses.">
  <meta name="theme-color" content="#0b1020">

  <!-- Link previews (WhatsApp, LinkedIn, X, etc.) -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= SITENAME ?>">
  <meta property="og:title" content="<?= !empty($data['title']) ? $data['title'] . ' | ' : '' ?><?= SITENAME ?>">
  <meta property="og:description" content="AI, machine learning, cloud and web solutions for growing businesses.">
  <meta property="og:image" content="<?= URLROOT ?>/assets/img/logo/fabhub-logo-1.png">
  <meta name="twitter:card" content="summary">
  <meta name="keywords" content="">

  <?php require_once APPROOT . "/views/inc/links.php"; ?>

</head>