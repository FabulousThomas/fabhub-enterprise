<?php $whyItems = content_items('why'); ?>
<?php if ($whyItems): ?>
<section id="why-us" class="fh-section">
    <div class="container">

        <div class="fh-section-head text-center" data-fh-reveal>
            <div class="fh-eyebrow">Why FABHUB</div>
            <h2 class="fh-heading">Built for businesses that can't afford to guess</h2>
        </div>

        <?php include APPROOT . '/views/inc/partials/_why_grid.php'; ?>

    </div>
</section>
<?php endif; ?>
