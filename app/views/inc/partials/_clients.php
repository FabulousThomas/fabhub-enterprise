<?php $stack = content_items('tech'); ?>
<?php if ($stack): ?>
<section id="stack" class="fh-stack">
    <div class="container">
        <p class="fh-stack__label">Technologies we build with</p>
    </div>
    <div class="fh-marquee">
        <div class="fh-marquee__track">
            <?php foreach ([false, true] as $duplicate): ?>
                <?php foreach ($stack as $tech): ?>
                    <span class="fh-chip"<?= $duplicate ? ' aria-hidden="true"' : '' ?>><?php if (!empty($tech['icon'])): ?><i class="bi <?= icon_class($tech['icon']) ?>"></i><?php endif; ?><?= e($tech['name'] ?? '') ?></span>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
