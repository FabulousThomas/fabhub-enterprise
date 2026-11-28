<?php include APPROOT . '/views/inc/head.php'; ?>

<body>

   <?php include APPROOT . '/views/inc/navbar.php'; ?>

   <main>
      <section class="fh-hero fh-hero--page" style="min-height:100vh; display:flex; align-items:center;">
         <span class="fh-hero__glow-2" aria-hidden="true"></span>
         <div class="container text-center">
            <div class="fh-pill mx-auto"><span class="fh-pill__tag">404</span> Page not found</div>
            <h1 class="fh-hero__title mx-auto">This page <span class="fh-accent">doesn't exist.</span></h1>
            <p class="fh-hero__sub mx-auto">The link may be broken or the page may have moved.</p>
            <div class="fh-hero__actions justify-content-center mb-0">
               <a href="<?= URLROOT ?>" class="fh-btn fh-btn--primary">Back to home <i class="bi bi-arrow-right"></i></a>
               <a href="<?= URLROOT ?>/#contact" class="fh-btn fh-btn--ghost">Contact us</a>
            </div>
         </div>
      </section>
   </main>

   <?php include APPROOT . '/views/inc/footer.php'; ?>
