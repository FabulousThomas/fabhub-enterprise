<?php include APPROOT . '/views/inc/head.php'; ?>

<?php
$p = $data['project'];
$facts = array_filter([
    'Client' => $p['client'] ?? '',
    'Type' => $p['type'] ?? '',
    'Year' => $p['year'] ?? '',
]);
$sections = array_filter([
    'The challenge' => paragraphs($p['challenge'] ?? ''),
    'What we built' => paragraphs($p['solution'] ?? ''),
    'Results' => paragraphs($p['results'] ?? ''),
]);
$gallery = array_filter([$p['image_2'] ?? '', $p['image_3'] ?? '']);
?>

<body class="work-page">

   <?php include APPROOT . '/views/inc/navbar.php'; ?>

   <main>
      <!-- Header -->
      <section class="fh-hero fh-hero--page fh-hero--project">
         <span class="fh-hero__glow-2" aria-hidden="true"></span>
         <div class="container">
            <a href="<?= URLROOT ?>/#portfolio" class="fh-back"><i class="bi bi-arrow-left"></i> All work</a>
            <?php if (!empty($p['type'])): ?><div class="fh-pill"><span class="fh-pill__tag">Case study</span><?= e($p['type']) ?></div><?php endif; ?>
            <h1 class="fh-hero__title"><?= e($p['name'] ?? '') ?></h1>
            <p class="fh-hero__sub"><?= e($p['summary'] ?? '') ?></p>
            <?php if (!empty($p['link'])): ?>
               <div class="fh-hero__actions mb-0">
                  <a href="<?= e($p['link']) ?>" class="fh-btn fh-btn--primary" target="_blank" rel="noopener">Visit live site <i class="bi bi-arrow-up-right"></i></a>
               </div>
            <?php endif; ?>
         </div>
      </section>

      <!-- Main screenshot -->
      <section class="fh-project-shot">
         <div class="container">
            <a href="<?= e(img_url($p['image'] ?? '')) ?>" class="glightbox fh-project-shot__frame" data-gallery="project">
               <?= responsive_img($p['image'] ?? '', ($p['name'] ?? '') . ' screenshot', '', '(max-width: 1199px) 100vw, 1140px', true) ?>
            </a>
         </div>
      </section>

      <!-- Details -->
      <section class="fh-section pt-0">
         <div class="container">
            <div class="row gy-5">
               <aside class="col-lg-4">
                  <div class="fh-facts">
                     <?php foreach ($facts as $label => $value): ?>
                        <div><span><?= $label ?></span><strong><?= e($value) ?></strong></div>
                     <?php endforeach; ?>
                     <?php if (!empty($p['tags'])): ?>
                        <div>
                           <span>Built with</span>
                           <ul class="fh-tags mt-2">
                              <?php foreach ((array) $p['tags'] as $tag): ?><li><?= e($tag) ?></li><?php endforeach; ?>
                           </ul>
                        </div>
                     <?php endif; ?>
                  </div>
               </aside>

               <div class="col-lg-8 fh-prose">
                  <?php if ($sections): ?>
                     <?php foreach ($sections as $heading => $paras): ?>
                        <h2 class="fh-project-h"><?= $heading ?></h2>
                        <?php foreach ($paras as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?>
                     <?php endforeach; ?>
                  <?php else: ?>
                     <p class="fh-lead"><?= e($p['summary'] ?? '') ?></p>
                     <p>Want to know more about how we built <?= e($p['name'] ?? 'this project') ?>, or something similar for your business? We'd be happy to walk you through it.</p>
                  <?php endif; ?>

                  <?php if ($gallery): ?>
                     <div class="fh-gallery">
                        <?php foreach ($gallery as $img): ?>
                           <a href="<?= e(img_url($img)) ?>" class="glightbox" data-gallery="project"><?= responsive_img($img, ($p['name'] ?? '') . ' screenshot', '', '(max-width: 767px) 100vw, 50vw') ?></a>
                        <?php endforeach; ?>
                     </div>
                  <?php endif; ?>
               </div>
            </div>
         </div>
      </section>

      <!-- Next project + CTA -->
      <section class="fh-cta-wrap pt-0">
         <div class="container">
            <?php if ($data['next']): $n = $data['next']; ?>
               <a href="<?= e(project_url($n)) ?>" class="fh-next">
                  <span><small>Next project</small><strong><?= e($n['name'] ?? '') ?></strong></span>
                  <i class="bi bi-arrow-right"></i>
               </a>
            <?php endif; ?>
            <div class="fh-cta d-lg-flex align-items-center justify-content-between gap-5 mt-4">
               <div>
                  <h2>Planning something similar?</h2>
                  <p>Tell us about your idea and we'll show you how we'd approach it.</p>
               </div>
               <div class="d-flex flex-wrap gap-3 mt-4 mt-lg-0 flex-shrink-0">
                  <a type="button" data-bs-toggle="modal" data-bs-target="#getQuote" class="fh-btn fh-btn--light">Get a Quote <i class="bi bi-arrow-right"></i></a>
               </div>
            </div>
         </div>
      </section>
   </main>

   <?php include APPROOT . '/views/inc/footer.php'; ?>
