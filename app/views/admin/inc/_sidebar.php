<?php
// Current path after /admin, used to highlight the open page
$adminPath = trim(preg_replace('#^admin/?#', '', $_GET['url'] ?? ''), '/');
$counts = admin_new_counts();

$navLink = function ($path, $icon, $label, $badge = 0) use ($adminPath) {
   $active = $path === '' ? $adminPath === '' : ($adminPath === $path || strpos($adminPath, $path . '/') === 0
      || ($path === 'enquiries' && strpos($adminPath, 'item/enquiries/') === 0)
      || ($path === 'messages' && strpos($adminPath, 'item/messages/') === 0));
   echo '<a href="' . URLROOT . '/admin' . ($path ? '/' . $path : '') . '" class="fh-side__link' . ($active ? ' is-active' : '') . '"'
      . ($active ? ' aria-current="page"' : '') . '>'
      . '<i class="bi ' . $icon . '" aria-hidden="true"></i><span>' . $label . '</span>'
      . ($badge ? '<span class="fh-side__badge" aria-label="' . $badge . ' new">' . ($badge > 99 ? '99+' : $badge) . '</span>' : '')
      . '</a>';
};
?>
<aside class="fh-side" id="fhSide" aria-label="Admin navigation">
   <div class="fh-side__brand">
      <a href="<?= URLROOT ?>/admin" class="fh-side__logo"><?= SITELOGO ?></a>
      <button type="button" class="fh-side__close d-lg-none" data-fh-side-close aria-label="Close menu"><i class="bi bi-x-lg"></i></button>
   </div>

   <nav class="fh-side__nav">
      <?php $navLink('', 'bi-speedometer2', 'Dashboard'); ?>

      <div class="fh-side__label">Inbox</div>
      <?php $navLink('enquiries', 'bi-file-earmark-text', 'Enquiries', $counts['enquiries']); ?>
      <?php $navLink('messages', 'bi-envelope', 'Messages', $counts['messages']); ?>
      <?php $navLink('compose', 'bi-send', 'Send an email'); ?>

      <div class="fh-side__label">Content</div>
      <?php $navLink('site/home', 'bi-house', 'Home page'); ?>
      <?php $navLink('content/about_point', 'bi-list-check', '"Who we are" points'); ?>
      <?php $navLink('content/service', 'bi-grid', 'Services'); ?>
      <?php $navLink('content/portfolio', 'bi-images', 'Portfolio'); ?>
      <?php $navLink('content/post', 'bi-journal-text', 'Blog posts'); ?>
      <?php $navLink('content/testimonial', 'bi-chat-quote', 'Testimonials'); ?>
      <?php $navLink('content/faq', 'bi-question-circle', 'FAQ'); ?>
      <?php $navLink('content/stat', 'bi-123', 'Numbers strip'); ?>
      <?php $navLink('content/tech', 'bi-cpu', 'Technologies'); ?>
      <?php $navLink('content/step', 'bi-signpost-split', 'How we work'); ?>
      <?php $navLink('content/why', 'bi-patch-check', 'Why us'); ?>
      <?php $navLink('site/about', 'bi-info-circle', 'About page'); ?>
      <?php $navLink('content/principle', 'bi-compass', 'Principles'); ?>
      <?php $navLink('content/team', 'bi-people', 'Team'); ?>

      <div class="fh-side__label">Site</div>
      <?php $navLink('site/contact', 'bi-telephone', 'Contact & social'); ?>
      <?php $navLink('site/sections', 'bi-toggles', 'Sections'); ?>
      <?php $navLink('site/seo', 'bi-search', 'Search & sharing'); ?>
      <?php if (isAdmin()) $navLink('site/notifications', 'bi-bell', 'Notifications'); ?>
      <?php if (isAdmin()) $navLink('health', 'bi-heart-pulse', 'Site health'); ?>

      <div class="fh-side__label">Account</div>
      <?php $navLink('account', 'bi-person-lock', 'My account'); ?>
      <?php if (isAdmin()) {
         $navLink('users', 'bi-people', 'Users');
         $navLink('activity', 'bi-clock-history', 'Activity');
         $navLink('backups', 'bi-archive', 'Backups');
      } ?>
   </nav>

   <div class="fh-side__foot">
      <div class="fh-side__user">
         <i class="bi bi-person-circle" aria-hidden="true"></i>
         <div class="text-truncate">
            <strong class="d-block text-truncate"><?= e($_SESSION['email'] ?? 'Admin') ?></strong>
            <small><?= isAdmin() ? 'Administrator' : 'Editor' ?></small>
         </div>
      </div>
      <form action="<?= URLROOT ?>/users/logout" method="POST" class="m-0">
         <?php csrf_input(); ?>
         <button type="submit" class="fh-side__logout" title="Log out" aria-label="Log out"><i class="bi bi-box-arrow-right"></i></button>
      </form>
   </div>
</aside>
<div class="fh-side__overlay" data-fh-side-close hidden></div>
