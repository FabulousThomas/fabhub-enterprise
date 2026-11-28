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
                    <li>
                        <i class="bi bi-diagram-3"></i>
                        <div><strong>Strategy first</strong><span>Every engagement starts with your business goals and a clear roadmap.</span></div>
                    </li>
                    <li>
                        <i class="bi bi-shield-lock"></i>
                        <div><strong>Security and governance</strong><span>Risk, compliance and data protection built in from day one.</span></div>
                    </li>
                    <li>
                        <i class="bi bi-graph-up-arrow"></i>
                        <div><strong>Measurable outcomes</strong><span>Clear benchmarks and reporting, so you always know what you're getting.</span></div>
                    </li>
                </ul>
            </div>

        </div>
    </div>
</section>
