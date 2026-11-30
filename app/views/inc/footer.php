<footer id="footer" class="fh-footer">
  <div class="container">
    <div class="row gy-5">

      <div class="col-lg-4 col-md-12">
        <a href="<?= URLROOT ?>" class="fh-footer__brand d-inline-block"><?= SITELOGO ?></a>
        <p class="fh-footer__about"><?= e(setting('footer_tagline')) ?></p>
        <?php
        $socials = array_filter([
            'X (Twitter)' => ['bi-twitter-x', setting('social_x')],
            'Facebook' => ['bi-facebook', setting('social_facebook')],
            'Instagram' => ['bi-instagram', setting('social_instagram')],
            'LinkedIn' => ['bi-linkedin', setting('social_linkedin')],
        ], fn($s) => $s[1] !== '');
        ?>
        <?php if ($socials): ?>
          <div class="fh-footer__social">
            <?php foreach ($socials as $label => [$icon, $url]): ?>
              <a href="<?= e($url) ?>" aria-label="<?= $label ?>" target="_blank" rel="noopener"><i class="bi <?= $icon ?>"></i></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="col-lg-2 col-6">
        <h4>Company</h4>
        <ul>
          <li><a href="<?= URLROOT ?>/about">About us</a></li>
          <li><a href="<?= URLROOT ?>/#process">How we work</a></li>
          <li><a href="<?= URLROOT ?>/#portfolio">Work</a></li>
          <?php if (published_posts(1)): ?><li><a href="<?= URLROOT ?>/blog">Insights</a></li><?php endif; ?>
          <li><a href="<?= URLROOT ?>/#contact">Contact</a></li>
        </ul>
      </div>

      <div class="col-lg-3 col-6">
        <h4>Services</h4>
        <ul>
          <?php foreach (array_slice(content_items('service'), 0, 5) as $svc): ?>
            <li><a href="<?= URLROOT ?>/#services"><?= e($svc['title'] ?? '') ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="col-lg-3 col-md-12">
        <h4>Get in touch</h4>
        <ul>
          <?php if (setting('contact_address') !== ''): ?><li><?= e(setting('contact_address')) ?></li><?php endif; ?>
          <?php if (setting('contact_phone') !== ''): ?><li><a href="<?= e(tel_href(setting('contact_phone'))) ?>"><?= e(setting('contact_phone')) ?></a></li><?php endif; ?>
          <?php if (setting('contact_email') !== ''): ?><li><a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a></li><?php endif; ?>
          <?php if (setting('contact_hours') !== ''): ?><li><?= e(setting('contact_hours')) ?></li><?php endif; ?>
        </ul>
      </div>

    </div>

    <div class="fh-footer__bottom">
      <span>&copy; <?= date("Y"); ?> <?= SITENAME ?>. All rights reserved.</span>
      <span>Built in Lagos.<?php if (!empty($gaConsent)): ?> · <a href="#" data-consent="open">Cookie settings</a><?php endif; ?></span>
    </div>
  </div>
</footer>

<?php showFlashToast(); ?>

<?php if (setting('contact_whatsapp') !== ''):
  // wa.me needs the number as digits only, with country code
  $waNumber = preg_replace('/\D/', '', html_entity_decode(setting('contact_whatsapp')));
  $waLink = 'https://wa.me/' . $waNumber . (setting('whatsapp_message') !== '' ? '?text=' . rawurlencode(setting('whatsapp_message')) : '');
?>
<a href="<?= e($waLink) ?>" class="fh-whatsapp" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
  <i class="bi bi-whatsapp" aria-hidden="true"></i><span>Chat with us</span>
</a>
<?php endif; ?>

<?php if (!empty($gaConsent)): ?>
<!-- Cookie choice for Google Analytics (handled in main.js; nothing loads until "Accept") -->
<div class="fh-consent" id="fhConsent" role="dialog" aria-live="polite" aria-label="Cookie choice" hidden>
  <p><i class="bi bi-cookie" aria-hidden="true"></i> We'd like to use cookies to count visits (Google Analytics), so we can improve the site. Nothing is shared for advertising.</p>
  <div class="fh-consent__actions">
    <button type="button" class="fh-btn fh-btn--primary" data-consent="granted">Accept</button>
    <button type="button" class="fh-btn fh-btn--ghost" data-consent="denied">No thanks</button>
  </div>
</div>
<?php endif; ?>

<!-- Scroll Top -->
<a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center" aria-label="Back to top"><i
    class="bi bi-arrow-up-short"></i></a>

<?php require_once APPROOT . "/views/inc/scripts.php" ?>

<?php include 'modal.php' ?>

</body>

</html>
