<?php
$faqs = [
    [
        'q' => 'What services do you offer?',
        'a' => 'AI and machine learning, large language model (LLM) solutions, AI automation and RAG systems, cloud infrastructure and migration, MLOps, and web development and design. You can use one service or have us cover the whole stack.',
    ],
    [
        'q' => 'How do I request a quote?',
        'a' => 'Click "Get a Quote" anywhere on the site and tell us about your project. We review every request and come back with questions and a tailored proposal.',
    ],
    [
        'q' => 'Can you tailor a solution to my business?',
        'a' => 'Yes. Every engagement starts with a discovery phase to understand your goals, users and data, so what we build fits your business rather than a template.',
    ],
    [
        'q' => 'Do you support projects after launch?',
        'a' => 'Yes. We monitor and optimise what we build, and offer ongoing support and improvements as your needs change.',
    ],
    [
        'q' => 'How can I reach your team?',
        'a' => 'Use the contact form below, email info@fabhub.com, or call +234 904 300 6201. Our office hours are Monday to Friday, 9:00 AM to 5:00 PM.',
    ],
];
?>
<section id="faq" class="fh-section fh-section--soft">
    <div class="container">
        <div class="row gy-5">

            <div class="col-lg-4" data-fh-reveal>
                <div class="fh-eyebrow">FAQ</div>
                <h2 class="fh-heading">Questions, answered</h2>
                <p class="fh-lead mb-4">Can't find what you're looking for? We're happy to help.</p>
                <a href="#contact" class="fh-link">Ask us directly <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="col-lg-8">
                <div class="fh-faq">
                    <?php foreach ($faqs as $i => $faq): ?>
                        <details class="fh-faq__item" data-fh-reveal <?= $i === 0 ? 'open' : '' ?>>
                            <summary><?= htmlspecialchars($faq['q']) ?><i class="bi bi-plus-lg" aria-hidden="true"></i></summary>
                            <p><?= htmlspecialchars($faq['a']) ?></p>
                        </details>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div>
</section>
