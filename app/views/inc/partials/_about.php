<section id="about" class="fh-section">
    <div class="container">
        <div class="row gy-5 align-items-center">

            <div class="col-lg-6" data-fh-reveal>
                <div class="fh-eyebrow">Who we are</div>
                <h2 class="fh-heading"><?= e(setting('about_heading')) ?></h2>
                <p class="fh-lead"><?= e(setting('about_text')) ?></p>
                <a href="<?= URLROOT ?>/about" class="fh-link mt-3">More about us <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="col-lg-6" data-fh-reveal style="--fh-delay:.1s">
                <ul class="fh-about__points">
                    <?php foreach (content_items('about_point') as $point): ?>
                        <li>
                            <i class="bi <?= icon_class($point['icon'] ?? '', 'bi-check2-circle') ?>"></i>
                            <div><strong><?= e($point['title'] ?? '') ?></strong><span><?= e($point['text'] ?? '') ?></span></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

        </div>
    </div>
</section>
