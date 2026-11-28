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
            <h1 class="fh-hero__title">We build <span class="fh-accent">digital foundations.</span></h1>
            <p class="fh-hero__sub">
               Enterprise technology that strengthens resilience, accelerates digital transformation and creates
               lasting competitive advantage.
            </p>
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
                  <h2 class="fh-heading">Technology treated as core infrastructure, not a side function.</h2>
               </div>
               <div class="col-lg-7 fh-prose" data-fh-reveal style="--fh-delay:.1s">
                  <p class="fh-lead">
                     Professional IT today needs more than technical execution. It needs strategic alignment,
                     governance discipline, cybersecurity vigilance and architecture that scales.
                  </p>
                  <p>
                     Our expertise spans enterprise software engineering, digital platforms, systems integration,
                     automation and AI-driven solutions. Every engagement is run with precision, accountability and
                     measurable performance benchmarks.
                  </p>
                  <p>
                     We don't just build websites or apps. We design and engineer secure, scalable digital ecosystems
                     that drive growth, improve how people engage with your business, and deliver results you can
                     measure.
                  </p>
                  <p>
                     With a multinational outlook, we apply globally recognised standards for reliability, compliance
                     and risk management, so our clients can compete confidently in fast-moving and regulated markets.
                  </p>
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
            <div class="fh-why" data-fh-reveal>
               <div class="fh-why__item">
                  <i class="bi bi-bullseye"></i>
                  <h3>Business outcomes first</h3>
                  <p>Technology choices follow your goals, never the other way round.</p>
               </div>
               <div class="fh-why__item">
                  <i class="bi bi-shield-lock"></i>
                  <h3>Secure by default</h3>
                  <p>Security, privacy and compliance designed in from the first sprint.</p>
               </div>
               <div class="fh-why__item">
                  <i class="bi bi-arrows-angle-expand"></i>
                  <h3>Built to scale</h3>
                  <p>Architecture that grows with your users, data and ambitions.</p>
               </div>
               <div class="fh-why__item">
                  <i class="bi bi-people"></i>
                  <h3>True partnership</h3>
                  <p>Transparent communication and long-term support after launch.</p>
               </div>
            </div>
         </div>
      </section>

      <!-- How we work (shared with the home page) -->
      <?php include APPROOT . '/views/inc/partials/_values.php' ?>

      <!-- Call to action -->
      <section class="fh-cta-wrap pt-5 mt-5">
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
