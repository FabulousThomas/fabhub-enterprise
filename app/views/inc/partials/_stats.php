<?php $stats = content_items('stat'); ?>
<?php if ($stats): ?>
<section id="stats" class="fh-strip">
    <div class="container">
        <div class="fh-strip__grid" data-fh-reveal style="--fh-cols:<?= min(count($stats), 4) ?>">
            <?php foreach ($stats as $stat): ?>
                <div class="fh-strip__item">
                    <div class="fh-strip__value"><?= e($stat['value'] ?? '') ?></div>
                    <div class="fh-strip__label"><?= e($stat['label'] ?? '') ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
