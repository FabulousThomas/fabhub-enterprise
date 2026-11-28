<?php
$services = content_items('service');

// Fill the 3-column grid neatly: featured cards take 2 columns, and the last card
// stretches to close any gap left in the final row.
$slots = 0;
foreach ($services as $s) {
    $slots += !empty($s['featured']) ? 2 : 1;
}
$gap = (3 - $slots % 3) % 3;
?>
<?php if ($services): ?>
<section id="services" class="fh-section fh-section--soft">
    <div class="container">

        <div class="fh-section-head" data-fh-reveal>
            <div class="fh-eyebrow">Services</div>
            <h2 class="fh-heading">Everything you need to build with AI</h2>
            <p class="fh-lead">From the first prototype to models running in production, one team covers the whole stack.</p>
        </div>

        <div class="fh-bento">
            <?php foreach ($services as $i => $service):
                $featured = !empty($service['featured']);
                $isLast = $i === count($services) - 1;
                $class = $featured ? 'fh-card--feature' : '';
                if ($isLast && !$featured && $gap === 2) {
                    $class = 'fh-card--wide';   // last card alone in its row: full width
                } elseif ($isLast && !$featured && $gap === 1) {
                    $class = 'fh-card--span2';  // one empty slot left: take two columns
                }
                ?>
                <article class="fh-card <?= $class ?>" data-fh-reveal style="--fh-delay:<?= ($i % 3) * 0.05 ?>s">
                    <div class="fh-card__icon"><i class="bi <?= icon_class($service['icon'] ?? '', 'bi-stars') ?>"></i></div>
                    <div>
                        <h3><?= e($service['title'] ?? '') ?></h3>
                        <p><?= e($service['description'] ?? '') ?></p>
                    </div>
                    <?php if (!empty($service['tags'])): ?>
                        <ul class="fh-tags">
                            <?php foreach ((array) $service['tags'] as $tag): ?>
                                <li><?= e($tag) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
