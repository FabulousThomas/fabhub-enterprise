<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <?php $pageTitle = (!empty($data['title']) ? $data['title'] . ' | ' : '') . SITENAME; ?>
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($data['description'] ?? setting('seo_description')) ?>">
  <meta name="theme-color" content="#0b1020">

  <!-- Link previews (WhatsApp, LinkedIn, X, etc.) -->
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= e(SITENAME) ?>">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e(setting('seo_description')) ?>">
  <meta property="og:image" content="<?= e(img_url(setting('seo_share_image'))) ?>">
  <meta name="twitter:card" content="summary_large_image">

  <?php require_once APPROOT . "/views/inc/links.php"; ?>

</head>