<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <?php $pageTitle = (!empty($data['title']) ? $data['title'] . ' | ' : '') . SITENAME; ?>
  <title><?= e($pageTitle) ?></title>
  <script>
    // Pick light/dark before anything is drawn (saved choice, else the system setting), so there is no flash
    (function () {
      var t = null;
      try { t = localStorage.getItem('fh-theme'); } catch (e) {}
      if (t !== 'light' && t !== 'dark') t = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
      document.documentElement.setAttribute('data-theme', t);
      document.documentElement.setAttribute('data-bs-theme', t);
    })();
  </script>
  <?php
  $meta = page_meta($data ?? []);
  ?>
  <meta name="description" content="<?= e($meta['description']) ?>">
  <meta name="theme-color" content="#0b1020">
  <?php if ($meta['noindex']): ?>
  <meta name="robots" content="noindex">
  <?php else: ?>
  <link rel="canonical" href="<?= e($meta['url']) ?>">
  <?php endif; ?>

  <!-- Link previews (WhatsApp, LinkedIn, X, etc.) -->
  <meta property="og:type" content="<?= e($meta['type']) ?>">
  <meta property="og:site_name" content="<?= e(SITENAME) ?>">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($meta['description']) ?>">
  <meta property="og:url" content="<?= e($meta['url']) ?>">
  <meta property="og:image" content="<?= e($meta['image']) ?>">
  <meta property="og:locale" content="en_NG">
  <?php if (!empty($data['published'])): ?>
  <meta property="article:published_time" content="<?= e($data['published']) ?>">
  <?php endif; ?>
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e($pageTitle) ?>">
  <meta name="twitter:description" content="<?= e($meta['description']) ?>">
  <meta name="twitter:image" content="<?= e($meta['image']) ?>">
  <?php foreach ($meta['schema'] as $schema): ?>
  <script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <?php endforeach; ?>

  <?php require_once APPROOT . "/views/inc/links.php"; ?>

  <?php
  // Visitor analytics (set under Search & sharing). Not on sign-in pages, and never for signed-in staff.
  $trackPage = strpos($_GET['url'] ?? '', 'users') !== 0 && !isStaff();
  $plausible = setting('analytics_plausible');
  $ga4 = setting('analytics_ga4');
  ?>
  <?php if ($trackPage && $plausible !== '' && preg_match('/^[a-z0-9.-]+$/i', $plausible)): ?>
  <script defer data-domain="<?= e($plausible) ?>" src="https://plausible.io/js/script.js"></script>
  <?php endif; ?>
  <?php if ($trackPage && preg_match('/^G-[A-Z0-9]{4,15}$/', $ga4)): ?>
  <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($ga4) ?>"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    gtag('js', new Date());
    gtag('config', <?= json_encode($ga4) ?>, { anonymize_ip: true });
  </script>
  <?php endif; ?>

</head>