<?php include APPROOT . '/views/inc/head.php'; ?>

<body class="about-page">

   <?php include APPROOT . '/views/inc/navbar.php'; ?>

   <main>

      <!-- Page hero -->
      <section class="fh-hero fh-hero--page">
         <span class="fh-hero__glow-2" aria-hidden="true"></span>
         <div class="container">
            <div class="fh-pill">
               <span class="fh-pill__tag">About</span>
               <?= SITENAME ?>
            </div>
            <h1 class="fh-hero__title"><?= e(setting('about_hero_title')) ?> <span class="fh-accent"><?= e(setting('about_hero_accent')) ?></span></h1>
            <p class="fh-hero__sub"><?= e(setting('about_hero_text')) ?></p>
            <div class="fh-hero__actions mb-0">
               <a href="#story" class="fh-btn fh-btn--primary">Our story <i class="bi bi-arrow-down"></i></a>
               <a type="button" data-bs-toggle="modal" data-bs-target="#getQuote" class="fh-btn fh-btn--ghost">Work with us</a>
            </div>
         </div>
      </section>

      <!-- Story -->
      <section id="story" class="fh-section">
         <div class="container">
            <div class="row gy-5">
               <div class="col-lg-5" data-fh-reveal>
                  <div class="fh-eyebrow">The Hub</div>
                  <h2 class="fh-heading"><?= e(setting('about_story_heading')) ?></h2>
               </div>
               <div class="col-lg-7 fh-prose" data-fh-reveal style="--fh-delay:.1s">
                  <?php
                  // Paragraphs are separated by blank lines in Admin › About page
                  $paragraphs = array_filter(array_map('trim', preg_split('/\R\s*\R/', setting('about_story'))));
                  foreach (array_values($paragraphs) as $i => $para): ?>
                     <p<?= $i === 0 ? ' class="fh-lead"' : '' ?>><?= nl2br(e($para)) ?></p>
                  <?php endforeach; ?>
               </div>
            </div>
         </div>
      </section>

      <?php include APPROOT . '/views/inc/partials/_stats.php' ?>

      <!-- Principles -->
      <section class="fh-section">
         <div class="container">
            <div class="fh-section-head text-center" data-fh-reveal>
               <div class="fh-eyebrow">What we stand for</div>
               <h2 class="fh-heading">Principles behind every project</h2>
            </div>
            <?php $whyItems = content_items('principle'); include APPROOT . '/views/inc/partials/_why_grid.php'; ?>
         </div>
      </section>

      <!-- How we work (shared with the home page) -->
      <?php include APPROOT . '/views/inc/partials/_values.php' ?>

      <?php include APPROOT . '/views/inc/partials/_teams.php' ?>

      <!-- Call to action -->
      <section class="fh-cta-wrap">
         <div class="container">
            <div class="fh-cta d-lg-flex align-items-center justify-content-between gap-5" data-fh-reveal>
               <div>
                  <h2>Let's build what's next.</h2>
                  <p>Tell us about your goals and we'll show you how technology can get you there.</p>
               </div>
               <div class="d-flex flex-wrap gap-3 mt-4 mt-lg-0 flex-shrink-0">
                  <a type="button" data-bs-toggle="modal" data-bs-target="#getQuote" class="fh-btn fh-btn--light">
                     Get a Quote <i class="bi bi-arrow-right"></i>
                  </a>
                  <a href="<?= URLROOT ?>/#portfolio" class="fh-btn fh-btn--ghost">See our work</a>
               </div>
            </div>
         </div>
      </section>

   </main>

   <?php include APPROOT . '/views/inc/footer.php'; ?>
