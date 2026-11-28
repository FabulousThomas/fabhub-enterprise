<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="utf-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <meta name="robots" content="noindex, nofollow">
   <title><?= e($data['title'] ?? 'Admin') ?> · <?= e(SITENAME) ?> admin</title>
   <link href="<?= URLROOT ?>/assets/img/logo/fabhub-favicon.png" rel="icon">

   <link href="https://fonts.googleapis.com" rel="preconnect">
   <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
   <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
      integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
   <link href="<?= URLROOT ?>/assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
   <link href="<?= URLROOT ?>/assets/css/modern.css?v=<?= @filemtime(dirname(APPROOT) . '/public/assets/css/modern.css') ?>" rel="stylesheet">
   <link href="<?= URLROOT ?>/assets/css/admin.css?v=<?= @filemtime(dirname(APPROOT) . '/public/assets/css/admin.css') ?>" rel="stylesheet">
</head>

<body class="fh-admin">
   <a href="#fh-main" class="visually-hidden-focusable fh-skip">Skip to content</a>
   <div class="fh-shell">
