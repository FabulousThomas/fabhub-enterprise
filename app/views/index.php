<?php include APPROOT . '/views/inc/head.php'; ?>

<body class="index-page">

  <?php include APPROOT . '/views/inc/navbar.php'; ?>

  <main class="main">

    <?php include APPROOT . '/views/inc/partials/_hero.php' ?>

    <!-- Technologies strip -->
    <?php include APPROOT . '/views/inc/partials/_clients.php' ?>

    <?php include APPROOT . '/views/inc/partials/_about.php' ?>

    <?php include APPROOT . '/views/inc/partials/_stats.php' ?>

    <!-- Services -->
    <?php include APPROOT . '/views/inc/partials/_features.php' ?>

    <!-- How we work -->
    <?php include APPROOT . '/views/inc/partials/_values.php' ?>

    <?php include APPROOT . '/views/inc/partials/_portfolio.php' ?>

    <!-- Why us -->
    <?php include APPROOT . '/views/inc/partials/_expertise.php' ?>

    <?php include APPROOT . '/views/inc/partials/_faqs.php' ?>

    <!-- Testimonials and team are hidden until there is real content for them -->
    <?php // include APPROOT . '/views/inc/partials/_testimonials.php' ?>
    <?php // include APPROOT . '/views/inc/partials/_teams.php' ?>

    <!-- Call to action -->
    <section class="fh-cta-wrap">
      <div class="container">
        <div class="fh-cta d-lg-flex align-items-center justify-content-between gap-5" data-fh-reveal>
          <div>
            <h2>Have an AI project in mind?</h2>
            <p>Tell us what you're building. We'll get back to you with ideas and a plan.</p>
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

    <?php include APPROOT . '/views/inc/partials/_contact.php' ?>

  </main>

  <?php include APPROOT . '/views/inc/footer.php'; ?>
