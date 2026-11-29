<?php $latestPosts = published_posts(3); ?>
<?php if ($latestPosts): ?>
<section id="insights" class="fh-section fh-section--soft">
    <div class="container">
        <div class="fh-section-head d-md-flex justify-content-between align-items-end gap-4" data-fh-reveal>
            <div>
                <div class="fh-eyebrow">Insights</div>
                <h2 class="fh-heading mb-md-0">Latest from our team</h2>
            </div>
            <a href="<?= URLROOT ?>/blog" class="fh-link">All articles <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="fh-posts" data-fh-reveal>
            <?php foreach ($latestPosts as $post) include APPROOT . '/views/inc/partials/_post_card.php'; ?>
        </div>
    </div>
</section>
<?php endif; ?>
