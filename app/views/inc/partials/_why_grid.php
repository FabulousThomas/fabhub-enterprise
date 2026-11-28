<?php
// Grid of icon + title + text items. Expects $whyItems (from content_items('why') or ('principle')).
?>
<div class="fh-why" data-fh-reveal>
    <?php foreach ($whyItems as $item): ?>
        <div class="fh-why__item">
            <i class="bi <?= icon_class($item['icon'] ?? '', 'bi-check2-circle') ?>"></i>
            <h3><?= e($item['title'] ?? '') ?></h3>
            <p><?= e($item['text'] ?? '') ?></p>
        </div>
    <?php endforeach; ?>
</div>
