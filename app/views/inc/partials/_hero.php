<section id="hero" class="fh-hero">
    <span class="fh-hero__glow-2" aria-hidden="true"></span>

    <div class="container">
        <div class="row align-items-center gy-4">

            <div class="col-lg-6">
                <div class="fh-pill">
                    <span class="fh-pill__tag">We build</span>
                    AI · Cloud · MLOps · Web
                </div>

                <h1 class="fh-hero__title">
                    <span class="fh-accent"><?= htmlspecialchars($data['hero_title'], ENT_QUOTES, 'UTF-8', false) ?></span>
                    <?= htmlspecialchars($data['hero_subtitle'], ENT_QUOTES, 'UTF-8', false) ?>
                </h1>

                <p class="fh-hero__sub">
                    We design, build and run intelligent software &mdash; from LLM-powered products and automation
                    to cloud infrastructure &mdash; so your team can move faster with less risk.
                </p>

                <div class="fh-hero__actions">
                    <a type="button" data-bs-toggle="modal" data-bs-target="#getQuote" class="fh-btn fh-btn--primary">
                        Get a Quote <i class="bi bi-arrow-right"></i>
                    </a>
                    <a href="#portfolio" class="fh-btn fh-btn--ghost">See our work</a>
                </div>

                <div class="fh-hero__meta">
                    <span><i class="bi bi-lightning-charge"></i> Fast, iterative delivery</span>
                    <span><i class="bi bi-shield-check"></i> Secure by design</span>
                    <span><i class="bi bi-headset"></i> 24/7 support</span>
                </div>
            </div>

            <div class="col-lg-6 fh-hero__visual">
                <div class="position-relative mx-lg-4">
                    <div class="fh-terminal" aria-hidden="true">
                        <div class="fh-terminal__bar">
                            <span class="fh-terminal__dot"></span>
                            <span class="fh-terminal__dot"></span>
                            <span class="fh-terminal__dot"></span>
                            <span class="fh-terminal__name">assistant.py</span>
                        </div>
<div class="fh-terminal__body"><span class="c-k">from</span> fabhub <span class="c-k">import</span> Pipeline, Retriever

<span class="c-m"># Answer questions from your own documents</span>
docs = Retriever(<span class="c-s">"company-knowledge"</span>)
bot  = Pipeline(model=<span class="c-s">"llm"</span>, context=docs)

answer = bot.<span class="c-f">ask</span>(<span class="c-s">"Summarise Q3 sales"</span>)
<span class="c-f">print</span>(answer)

<span class="c-m">$</span> python assistant.py
<span class="c-ok">✓</span> 128 documents indexed
<span class="c-ok">✓</span> Answer ready in 1.4s</div>
                    </div>

                    <div class="fh-float fh-float--b">
                        <span class="fh-float__icon"><i class="bi bi-cloud-check"></i></span>
                        <div>Deployed<small>Cloud &middot; auto-scaling</small></div>
                    </div>
                    <div class="fh-float fh-float--a">
                        <span class="fh-float__icon"><i class="bi bi-cpu"></i></span>
                        <div>Model in production<small>Monitored 24/7</small></div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>
