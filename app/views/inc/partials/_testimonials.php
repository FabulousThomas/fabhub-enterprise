<?php $testimonials = content_items('testimonial'); ?>
<?php if ($testimonials): ?>
<section id="testimonials" class="fh-section fh-section--soft">
    <div class="container">

        <div class="fh-section-head text-center" data-fh-reveal>
            <div class="fh-eyebrow">Testimonials</div>
            <h2 class="fh-heading"><?= e(setting('testimonials_heading')) ?></h2>
        </div>

        <div class="fh-testimonials<?= count($testimonials) === 1 ? ' fh-testimonials--single' : '' ?>">
            <?php foreach ($testimonials as $t): ?>
                <figure class="fh-testimonial" data-fh-reveal>
                    <i class="bi bi-quote fh-testimonial__mark" aria-hidden="true"></i>
                    <blockquote class="fh-testimonial__text"><?= nl2br(e($t['quote'] ?? '')) ?></blockquote>
                    <figcaption class="fh-person">
                        <?php if (!empty($t['photo'])): ?>
                            <?= responsive_img($t['photo'], '', 'fh-person__photo', '56px') ?>
                        <?php else: ?>
                            <span class="fh-person__photo fh-person__initials" aria-hidden="true"><?= e(initials($t['name'] ?? '')) ?></span>
                        <?php endif; ?>
                        <span>
                            <?php if (!empty($t['link'])): ?>
                                <a href="<?= e($t['link']) ?>" target="_blank" rel="noopener nofollow" class="fh-person__name"><?= e($t['name'] ?? '') ?></a>
                            <?php else: ?>
                                <strong class="fh-person__name"><?= e($t['name'] ?? '') ?></strong>
                            <?php endif; ?>
                            <?php if (!empty($t['role'])): ?><span class="fh-person__role"><?= e($t['role']) ?></span><?php endif; ?>
                        </span>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>

    </div>
</section>
<?php endif; ?>
