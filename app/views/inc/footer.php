<footer id="footer" class="fh-footer">
  <div class="container">
    <div class="row gy-5">

      <div class="col-lg-4 col-md-12">
        <a href="<?= URLROOT ?>" class="fh-footer__brand d-inline-block"><?= SITELOGO ?></a>
        <p class="fh-footer__about">AI, cloud and software engineering for businesses that want to grow with confidence.</p>
        <div class="fh-footer__social">
          <a href="#" aria-label="X (Twitter)"><i class="bi bi-twitter-x"></i></a>
          <a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
          <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
          <a href="#" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a>
        </div>
      </div>

      <div class="col-lg-2 col-6">
        <h4>Company</h4>
        <ul>
          <li><a href="<?= URLROOT ?>/about">About us</a></li>
          <li><a href="<?= URLROOT ?>/#process">How we work</a></li>
          <li><a href="<?= URLROOT ?>/#portfolio">Work</a></li>
          <li><a href="<?= URLROOT ?>/#contact">Contact</a></li>
        </ul>
      </div>

      <div class="col-lg-3 col-6">
        <h4>Services</h4>
        <ul>
          <li><a href="<?= URLROOT ?>/#services">AI &amp; Machine Learning</a></li>
          <li><a href="<?= URLROOT ?>/#services">Large Language Models</a></li>
          <li><a href="<?= URLROOT ?>/#services">Cloud &amp; MLOps</a></li>
          <li><a href="<?= URLROOT ?>/#services">Web Development</a></li>
        </ul>
      </div>

      <div class="col-lg-3 col-md-12">
        <h4>Get in touch</h4>
        <ul>
          <li>Jakande Estate, Oshodi-Isolo, Lagos 100102</li>
          <li><a href="tel:+2349043006201">+234 904 300 6201</a></li>
          <li><a href="mailto:info@fabhub.com">info@fabhub.com</a></li>
          <li>Mon &ndash; Fri, 9:00 AM &ndash; 5:00 PM</li>
        </ul>
      </div>

    </div>

    <div class="fh-footer__bottom">
      <span>&copy; <?= date("Y"); ?> <?= SITENAME ?>. All rights reserved.</span>
      <span>Built in Lagos.</span>
    </div>
  </div>
</footer>

<?php showFlashToast(); ?>

<!-- Scroll Top -->
<a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center" aria-label="Back to top"><i
    class="bi bi-arrow-up-short"></i></a>

<?php require_once APPROOT . "/views/inc/scripts.php" ?>

<?php include 'modal.php' ?>

</body>

</html>
