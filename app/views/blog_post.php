<?php include APPROOT . '/views/inc/head.php'; ?>

<?php $p = $data['post']; ?>

<body class="blog-post-page">

   <?php include APPROOT . '/views/inc/navbar.php'; ?>

   <main>
      <article>
         <header class="fh-hero fh-hero--page fh-hero--post">
            <span class="fh-hero__glow-2" aria-hidden="true"></span>
            <div class="container fh-article-width">
               <a href="<?= URLROOT ?>/blog" class="fh-back"><i class="bi bi-arrow-left"></i> All insights</a>
               <h1 class="fh-hero__title"><?= e($p['title'] ?? '') ?></h1>
               <p class="fh-hero__sub"><?= e($p['excerpt'] ?? '') ?></p>
               <div class="fh-post-meta">
                  <?php if (!empty($p['author'])): ?><span><i class="bi bi-person"></i> <?= e($p['author']) ?></span><?php endif; ?>
                  <span><i class="bi bi-calendar3"></i> <time datetime="<?= e($p['date']) ?>"><?= e(date('j F Y', strtotime($p['date']))) ?></time></span>
                  <span><i class="bi bi-clock"></i> <?= reading_minutes($p['body'] ?? '') ?> min read</span>
               </div>
            </div>
         </header>

         <?php if (!empty($p['cover'])): ?>
            <div class="container fh-article-width fh-post-cover">
               <?= responsive_img($p['cover'], '', '', '(max-width: 991px) 100vw, 860px', true) ?>
            </div>
         <?php endif; ?>

         <section class="fh-section pt-5">
            <div class="container fh-article-width">
               <div class="fh-article"><?= render_article($p['body'] ?? '') ?></div>

               <?php if (!empty($p['tags'])): ?>
                  <ul class="fh-tags mt-5">
                     <?php foreach ((array) $p['tags'] as $tag): ?><li><?= e($tag) ?></li><?php endforeach; ?>
                  </ul>
               <?php endif; ?>

               <div class="fh-cta d-lg-flex align-items-center justify-content-between gap-4 mt-5">
                  <div>
                     <h2>Want help putting this into practice?</h2>
                     <p>Tell us about your project and we'll show you how we'd approach it.</p>
                  </div>
                  <div class="mt-4 mt-lg-0 flex-shrink-0">
                     <a type="button" data-bs-toggle="modal" data-bs-target="#getQuote" class="fh-btn fh-btn--light">Get a Quote <i class="bi bi-arrow-right"></i></a>
                  </div>
               </div>
            </div>
         </section>
      </article>

      <?php if ($data['more']): ?>
         <section class="fh-section fh-section--soft">
            <div class="container">
               <div class="fh-section-head d-flex justify-content-between align-items-end gap-3">
                  <h2 class="fh-heading mb-0">More insights</h2>
                  <a href="<?= URLROOT ?>/blog" class="fh-link">All articles <i class="bi bi-arrow-right"></i></a>
               </div>
               <div class="fh-posts">
                  <?php foreach ($data['more'] as $post) include APPROOT . '/views/inc/partials/_post_card.php'; ?>
               </div>
            </div>
         </section>
      <?php endif; ?>
   </main>

   <?php include APPROOT . '/views/inc/footer.php'; ?>
