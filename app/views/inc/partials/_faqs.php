<?php $faqs = content_items('faq'); ?>
<?php if ($faqs): ?>
<section id="faq" class="fh-section fh-section--soft">
    <div class="container">
        <div class="row gy-5">

            <div class="col-lg-4" data-fh-reveal>
                <div class="fh-eyebrow">FAQ</div>
                <h2 class="fh-heading"><?= e(setting('faq_heading')) ?></h2>
                <p class="fh-lead mb-4"><?= e(setting('faq_lead')) ?></p>
                <a href="#contact" class="fh-link">Ask us directly <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="col-lg-8">
                <div class="fh-faq">
                    <?php foreach ($faqs as $i => $faq): ?>
                        <details class="fh-faq__item" data-fh-reveal <?= $i === 0 ? 'open' : '' ?>>
                            <summary><?= e($faq['question'] ?? '') ?><i class="bi bi-plus-lg" aria-hidden="true"></i></summary>
                            <p><?= e($faq['answer'] ?? '') ?></p>
                        </details>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div>
</section>
<?php endif; ?>
