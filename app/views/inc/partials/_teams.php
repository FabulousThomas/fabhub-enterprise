<?php $team = content_items('team'); ?>
<?php if ($team): ?>
<section id="team" class="fh-section">
    <div class="container">

        <div class="fh-section-head text-center" data-fh-reveal>
            <div class="fh-eyebrow">Team</div>
            <h2 class="fh-heading"><?= e(setting('team_heading')) ?></h2>
            <?php if (setting('team_lead') !== ''): ?><p class="fh-lead mx-auto"><?= e(setting('team_lead')) ?></p><?php endif; ?>
        </div>

        <div class="fh-team">
            <?php foreach ($team as $m): ?>
                <article class="fh-member" data-fh-reveal>
                    <div class="fh-member__photo">
                        <?php if (!empty($m['photo'])): ?>
                            <?= responsive_img($m['photo'], $m['name'] ?? '', '', '(max-width: 575px) 100vw, (max-width: 991px) 50vw, 25vw') ?>
                        <?php else: ?>
                            <span class="fh-member__initials" aria-hidden="true"><?= e(initials($m['name'] ?? '')) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="fh-member__body">
                        <h3 class="fh-member__name"><?= e($m['name'] ?? '') ?></h3>
                        <div class="fh-member__role"><?= e($m['role'] ?? '') ?></div>
                        <?php if (!empty($m['bio'])): ?><p class="fh-member__bio"><?= e($m['bio']) ?></p><?php endif; ?>
                        <?php if (!empty($m['linkedin']) || !empty($m['x'])): ?>
                            <div class="fh-member__links">
                                <?php if (!empty($m['linkedin'])): ?><a href="<?= e($m['linkedin']) ?>" target="_blank" rel="noopener" aria-label="<?= e($m['name'] ?? '') ?> on LinkedIn"><i class="bi bi-linkedin"></i></a><?php endif; ?>
                                <?php if (!empty($m['x'])): ?><a href="<?= e($m['x']) ?>" target="_blank" rel="noopener" aria-label="<?= e($m['name'] ?? '') ?> on X"><i class="bi bi-twitter-x"></i></a><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

    </div>
</section>
<?php endif; ?>
