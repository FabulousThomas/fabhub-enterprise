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
                  <li><a href="<?= URLROOT ?>/#contact">Contact</a></li>
                  <li class="fh-menu-cta"><a href="#" data-bs-toggle="modal" data-bs-target="#getQuote">Get a Quote <i class="bi bi-arrow-right"></i></a></li>
              </ul>
              <button type="button" class="mobile-nav-toggle d-xl-none bi bi-list" aria-label="Open menu"
                  aria-expanded="false" aria-controls="navmenu"></button>
          </nav>

          <a class="btn-getstarted flex-md-shrink-0" type="button" data-bs-toggle="modal" data-bs-target="#getQuote">Get a Quote</a>

      </div>
  </header>
