<?php include APPROOT . '/views/inc/head.php'; ?>

<body class="index-page">

  <?php include APPROOT . '/views/inc/navbar.php'; ?>

  <main class="main">

    <?php include APPROOT . '/views/inc/partials/_hero.php' ?>

    <?php
    // Sections in page order; each can be switched off in Admin › Site › Sections
    $sections = [
      'show_stack' => '_clients.php',      // technologies strip
      'show_about' => '_about.php',
      'show_stats' => '_stats.php',
      'show_services' => '_features.php',
      'show_process' => '_values.php',     // how we work
      'show_portfolio' => '_portfolio.php',
      'show_why' => '_expertise.php',      // why us
      'show_faq' => '_faqs.php',
      'show_blog' => '_blog.php',          // latest posts (only when some are published)
    ];
    foreach ($sections as $toggle => $partial) {
      if (setting_on($toggle)) {
        include APPROOT . '/views/inc/partials/' . $partial;
      }
    }
    ?>

    <!-- Testimonials and team are hidden until there is real content for them -->
    <?php // include APPROOT . '/views/inc/partials/_testimonials.php' ?>
    <?php // include APPROOT . '/views/inc/partials/_teams.php' ?>

    <?php if (setting_on('show_cta')): ?>
    <section class="fh-cta-wrap">
      <div class="container">
        <div class="fh-cta d-lg-flex align-items-center justify-content-between gap-5" data-fh-reveal>
          <div>
            <h2><?= e(setting('cta_title')) ?></h2>
            <p><?= e(setting('cta_text')) ?></p>
          </div>
          <div class="d-flex flex-wrap gap-3 mt-4 mt-lg-0 flex-shrink-0">
            <a type="button" data-bs-toggle="modal" data-bs-target="#getQuote" class="fh-btn fh-btn--light">
              Get a Quote <i class="bi bi-arrow-right"></i>
            </a>
            <a href="#contact" class="fh-btn fh-btn--ghost">Contact us</a>
          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <?php if (setting_on('show_contact')) include APPROOT . '/views/inc/partials/_contact.php'; ?>

  </main>

  <?php include APPROOT . '/views/inc/footer.php'; ?>
