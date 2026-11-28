<?php $steps = content_items('step'); ?>
<?php if ($steps): ?>
<section id="process" class="fh-section fh-section--dark">
    <div class="container">

        <div class="fh-section-head" data-fh-reveal>
            <div class="fh-eyebrow">How we work</div>
            <h2 class="fh-heading"><?= e(setting('process_heading')) ?></h2>
            <p class="fh-lead"><?= e(setting('process_lead')) ?></p>
        </div>

        <div class="fh-steps">
            <?php foreach ($steps as $i => $step): ?>
                <div class="fh-step" data-fh-reveal style="--fh-delay:<?= $i * 0.08 ?>s">
                    <div class="fh-step__num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></div>
                    <h3><?= e($step['title'] ?? '') ?></h3>
                    <p><?= e($step['text'] ?? '') ?></p>
                </div>
            <?php endforeach; ?>
        </div>

    </div>
</section>
<?php endif; ?>
