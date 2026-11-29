  <header id="header" class="header d-flex align-items-center fixed-top">
      <div class="container-fluid container-xl position-relative d-flex align-items-center">

          <a href="<?= URLROOT ?>" class="logo d-flex align-items-center me-auto">
              <?= SITELOGO ?>
          </a>

          <nav id="navmenu" class="navmenu">
              <ul>
                  <li><a href="<?= URLROOT ?>/#services">Services</a></li>
                  <li><a href="<?= URLROOT ?>/#process">Process</a></li>
                  <li><a href="<?= URLROOT ?>/#portfolio">Work</a></li>
                  <li><a href="<?= URLROOT ?>/about">About</a></li>
                  <?php if (published_posts(1)): ?><li><a href="<?= URLROOT ?>/blog">Insights</a></li><?php endif; ?>
                  <li><a href="<?= URLROOT ?>/#contact">Contact</a></li>
                  <li class="fh-menu-cta"><a href="#" data-bs-toggle="modal" data-bs-target="#getQuote">Get a Quote <i class="bi bi-arrow-right"></i></a></li>
              </ul>
              <button type="button" class="mobile-nav-toggle d-xl-none bi bi-list" aria-label="Open menu"
                  aria-expanded="false" aria-controls="navmenu"></button>
          </nav>

          <a class="btn-getstarted flex-md-shrink-0" type="button" data-bs-toggle="modal" data-bs-target="#getQuote">Get a Quote</a>

          <button type="button" class="fh-theme-toggle" data-theme-toggle aria-label="Switch to dark mode" title="Switch light/dark mode">
              <i class="bi bi-moon-stars" aria-hidden="true"></i><i class="bi bi-sun" aria-hidden="true"></i>
          </button>

      </div>
  </header>
