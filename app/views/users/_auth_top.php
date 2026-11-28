<?php
// Shared layout for the sign-in and sign-up pages.
// Expects $data['title'] and $data['description']; $authSide sets the left panel copy.
include APPROOT . '/views/inc/head.php';
?>

<body class="fh-auth-page">
    <main class="fh-auth">

        <aside class="fh-auth__side">
            <span class="fh-hero__glow-2" aria-hidden="true"></span>
            <a href="<?= URLROOT ?>" class="fh-auth__logo"><?= SITELOGO ?></a>
            <div>
                <h2><?= $authSide ?? 'Build what\'s next with ' . SITENAME ?></h2>
                <ul class="fh-auth__points">
                    <li><i class="bi bi-stars"></i> AI &amp; machine learning</li>
                    <li><i class="bi bi-cloud"></i> Cloud &amp; MLOps</li>
                    <li><i class="bi bi-window-stack"></i> Web platforms</li>
                </ul>
            </div>
            <small>&copy; <?= date('Y') ?> <?= SITENAME ?></small>
        </aside>

        <section class="fh-auth__main">
            <div class="fh-auth__card">
                <a href="<?= URLROOT ?>" class="fh-auth__back"><i class="bi bi-arrow-left"></i> Back to site</a>
                <h1><?= htmlspecialchars($data['title'] ?? '') ?></h1>
                <p class="fh-auth__desc"><?= htmlspecialchars($data['description'] ?? '') ?></p>
                <?php flashMsg('users_msg'); ?>
