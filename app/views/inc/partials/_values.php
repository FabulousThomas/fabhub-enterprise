<?php $steps = content_items('step'); ?>
<?php if ($steps): ?>
<section id="process" class="fh-section fh-section--dark">
    <div class="container">

        <div class="fh-section-head" data-fh-reveal>
            <div class="fh-eyebrow">How we work</div>
            <h2 class="fh-heading">From idea to production in <?= count($steps) === 4 ? 'four' : count($steps) ?> steps</h2>
            <p class="fh-lead">A clear, repeatable process that keeps you in control and gets value into users' hands early.</p>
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
