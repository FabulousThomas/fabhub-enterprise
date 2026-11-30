<?php
// One blog post card. Expects $post.
$url = post_url($post);
?>
<article class="fh-post-card">
    <a href="<?= e($url) ?>" class="fh-post-card__media" tabindex="-1" aria-hidden="true">
        <?php if (!empty($post['cover'])): ?>
            <?= responsive_img($post['cover'], '', '', '(max-width: 767px) 100vw, (max-width: 1199px) 50vw, 33vw') ?>
        <?php else: ?>
            <span class="fh-post-card__placeholder"><i class="bi bi-journal-text"></i></span>
        <?php endif; ?>
    </a>
    <div class="fh-post-card__body">
        <div class="fh-post-card__meta">
            <time datetime="<?= e($post['date']) ?>"><?= e(date('j M Y', strtotime($post['date']))) ?></time>
            <span>· <?= reading_minutes($post['body'] ?? '') ?> min read</span>
        </div>
        <h3><a href="<?= e($url) ?>"><?= e($post['title'] ?? '') ?></a></h3>
        <p><?= e($post['excerpt'] ?? '') ?></p>
        <a href="<?= e($url) ?>" class="fh-link">Read article <i class="bi bi-arrow-right"></i></a>
    </div>
</article>
