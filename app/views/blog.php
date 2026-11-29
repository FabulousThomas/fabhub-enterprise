<?php include APPROOT . '/views/inc/head.php'; ?>

<body class="blog-page">

   <?php include APPROOT . '/views/inc/navbar.php'; ?>

   <main>
      <section class="fh-hero fh-hero--page">
         <span class="fh-hero__glow-2" aria-hidden="true"></span>
         <div class="container">
            <div class="fh-pill"><span class="fh-pill__tag">Insights</span>Ideas from our team</div>
            <h1 class="fh-hero__title">Notes on <span class="fh-accent">AI, cloud and software.</span></h1>
            <p class="fh-hero__sub">Practical articles on building with modern technology, from strategy to production.</p>
         </div>
      </section>

      <section class="fh-section">
         <div class="container">
            <?php if (!$data['posts']): ?>
               <div class="text-center py-5">
                  <i class="bi bi-journal-text" style="font-size:42px;color:#cbd5e1"></i>
                  <h2 class="fh-heading mt-3" style="font-size:26px">No articles yet</h2>
                  <p class="fh-lead mx-auto">We're working on our first posts. Check back soon.</p>
                  <a href="<?= URLROOT ?>" class="fh-link">Back to home <i class="bi bi-arrow-right"></i></a>
               </div>
            <?php else: ?>
               <div class="fh-posts">
                  <?php foreach ($data['posts'] as $post) include APPROOT . '/views/inc/partials/_post_card.php'; ?>
               </div>

               <?php if ($data['pages'] > 1): ?>
                  <nav class="fh-blog-pages" aria-label="Pages">
                     <?php if ($data['page'] > 1): ?>
                        <a href="<?= URLROOT ?>/blog<?= $data['page'] > 2 ? '?page=' . ($data['page'] - 1) : '' ?>" class="fh-btn fh-btn--ghost-dark"><i class="bi bi-arrow-left"></i> Newer</a>
                     <?php endif; ?>
                     <span>Page <?= $data['page'] ?> of <?= $data['pages'] ?></span>
                     <?php if ($data['page'] < $data['pages']): ?>
                        <a href="<?= URLROOT ?>/blog?page=<?= $data['page'] + 1 ?>" class="fh-btn fh-btn--ghost-dark">Older <i class="bi bi-arrow-right"></i></a>
                     <?php endif; ?>
                  </nav>
               <?php endif; ?>
            <?php endif; ?>
         </div>
      </section>
   </main>

   <?php include APPROOT . '/views/inc/footer.php'; ?>
