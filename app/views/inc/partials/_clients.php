<?php
// Technologies shown in the scrolling strip. Edit to match what the team actually uses.
$stack = [
    ['Python', 'bi-filetype-py'],
    ['PyTorch', 'bi-fire'],
    ['OpenAI', 'bi-stars'],
    ['LangChain', 'bi-link-45deg'],
    ['AWS', 'bi-amazon'],
    ['Google Cloud', 'bi-google'],
    ['Azure', 'bi-microsoft'],
    ['Docker', 'bi-box-seam'],
    ['Kubernetes', 'bi-diagram-3'],
    ['PHP', 'bi-filetype-php'],
    ['React', 'bi-filetype-jsx'],
    ['MySQL', 'bi-database'],
    ['GitHub', 'bi-github'],
];
?>
<section id="stack" class="fh-stack">
    <div class="container">
        <p class="fh-stack__label">Technologies we build with</p>
    </div>
    <div class="fh-marquee">
        <div class="fh-marquee__track">
            <?php foreach ([false, true] as $duplicate): ?>
                <?php foreach ($stack as [$name, $icon]): ?>
                    <span class="fh-chip"<?= $duplicate ? ' aria-hidden="true"' : '' ?>><i class="bi <?= $icon ?>"></i><?= $name ?></span>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
