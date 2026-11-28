<?php
// Real projects only. Add a new entry here to show it on the home page.
$projects = [
    [
        'name' => 'Metalink',
        'type' => 'Web3 marketplace',
        'image' => 'web-1.webp',
        'summary' => 'A marketplace for buying and selling NFTs with Ethereum. Users explore collections, compare prices and purchase digital collectibles directly.',
        'tags' => ['Marketplace', 'Ethereum', 'Web app'],
    ],
    [
        'name' => 'FindGigs',
        'type' => 'Talent platform',
        'image' => 'web-2.webp',
        'summary' => 'Connects freelancers with tech job opportunities. Search gigs by skill and location, post jobs and browse listings in one place.',
        'tags' => ['Job board', 'Search', 'Web app'],
    ],
    [
        'name' => 'FBM Stream',
        'type' => 'Music streaming',
        'image' => 'web-3.webp',
        'summary' => 'A streaming and production platform where artists upload tracks, manage profiles and engage fans through playlists, events and rewards.',
        'tags' => ['Streaming', 'Creator tools', 'Payments'],
    ],
    [
        'name' => 'Market-Hub',
        'type' => 'E-commerce',
        'image' => 'web-5.webp',
        'summary' => 'An online store that lets customers shop a wide range of products with a fast, simple checkout experience.',
        'tags' => ['E-commerce', 'Checkout', 'Web app'],
    ],
];
?>
<section id="portfolio" class="fh-section fh-section--soft">
    <div class="container">

        <div class="fh-section-head d-md-flex justify-content-between align-items-end gap-4" data-fh-reveal>
            <div>
                <div class="fh-eyebrow">Selected work</div>
                <h2 class="fh-heading mb-md-0">Products we've built</h2>
            </div>
            <p class="fh-lead mb-0" style="max-width:420px">Platforms designed, engineered and launched for clients across marketplaces, media and commerce.</p>
        </div>

        <div class="fh-work">
            <?php foreach ($projects as $i => $project):
                $img = URLROOT . '/assets/img/portfolio/' . $project['image']; ?>
                <article class="fh-case" data-fh-reveal style="--fh-delay:<?= ($i % 2) * 0.08 ?>s">
                    <a href="<?= $img ?>" class="fh-case__media glightbox" data-gallery="portfolio"
                        title="<?= htmlspecialchars($project['name']) ?>" aria-label="View <?= htmlspecialchars($project['name']) ?> screenshot">
                        <img src="<?= $img ?>" alt="<?= htmlspecialchars($project['name']) ?> screenshot" loading="lazy">
                        <span class="fh-case__zoom"><i class="bi bi-arrows-angle-expand"></i></span>
                    </a>
                    <div class="fh-case__body">
                        <div class="fh-case__type"><?= htmlspecialchars($project['type']) ?></div>
                        <h3><?= htmlspecialchars($project['name']) ?></h3>
                        <p><?= htmlspecialchars($project['summary']) ?></p>
                        <ul class="fh-tags">
                            <?php foreach ($project['tags'] as $tag): ?>
                                <li><?= htmlspecialchars($tag) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

    </div>
</section>
