<?php $projects = content_items('portfolio'); ?>
<?php if ($projects): ?>
<section id="portfolio" class="fh-section fh-section--soft">
    <div class="container">

        <div class="fh-section-head d-md-flex justify-content-between align-items-end gap-4" data-fh-reveal>
            <div>
                <div class="fh-eyebrow">Selected work</div>
                <h2 class="fh-heading mb-md-0">Products we've built</h2>
            </div>
            <p class="fh-lead mb-0" style="max-width:420px">Platforms designed, engineered and launched for clients across marketplaces, media and commerce.</p>
        </div>

        <div class="fh-work">
            <?php foreach ($projects as $i => $project):
                $img = img_url($project['image'] ?? '');
                $name = $project['name'] ?? ''; ?>
                <article class="fh-case" data-fh-reveal style="--fh-delay:<?= ($i % 2) * 0.08 ?>s">
                    <a href="<?= e($img) ?>" class="fh-case__media glightbox" data-gallery="portfolio"
                        title="<?= e($name) ?>" aria-label="View <?= e($name) ?> screenshot">
                        <img src="<?= e($img) ?>" alt="<?= e($name) ?> screenshot" loading="lazy">
                        <span class="fh-case__zoom"><i class="bi bi-arrows-angle-expand"></i></span>
                    </a>
                    <div class="fh-case__body">
                        <?php if (!empty($project['type'])): ?>
                            <div class="fh-case__type"><?= e($project['type']) ?></div>
                        <?php endif; ?>
                        <h3><?= e($name) ?></h3>
                        <p><?= e($project['summary'] ?? '') ?></p>
                        <?php if (!empty($project['tags'])): ?>
                            <ul class="fh-tags">
                                <?php foreach ((array) $project['tags'] as $tag): ?>
                                    <li><?= e($tag) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php if (!empty($project['link'])): ?>
                            <a href="<?= e($project['link']) ?>" class="fh-link mt-3" target="_blank" rel="noopener">Visit site <i class="bi bi-arrow-up-right"></i></a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

    </div>
</section>
<?php endif; ?>
