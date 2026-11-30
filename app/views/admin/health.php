<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php
$icons = [
    'ok' => ['bi-check-circle-fill', 'text-success', 'OK'],
    'warn' => ['bi-exclamation-triangle-fill', 'text-warning', 'Needs attention'],
    'fail' => ['bi-x-octagon-fill', 'text-danger', 'Problem'],
    'info' => ['bi-info-circle-fill', 'text-secondary', 'Note'],
];
$totals = ['fail' => 0, 'warn' => 0, 'ok' => 0, 'info' => 0];
foreach ($data['groups'] as $checks) {
    foreach ($checks as $c) {
        $totals[$c['status']]++;
    }
}
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <div class="bg-light rounded p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <h4 class="mb-1">Site health</h4>
                    <p class="text-muted mb-0">
                        <?php if ($totals['fail']): ?>
                            <strong class="text-danger"><?= $totals['fail'] ?> problem<?= $totals['fail'] === 1 ? '' : 's' ?></strong> to fix<?= $totals['warn'] ? ', and ' . $totals['warn'] . ' thing' . ($totals['warn'] === 1 ? '' : 's') . ' to look at' : '' ?>.
                        <?php elseif ($totals['warn']): ?>
                            No problems. <?= $totals['warn'] ?> thing<?= $totals['warn'] === 1 ? '' : 's' ?> worth looking at.
                        <?php else: ?>
                            Everything checked is in good shape.
                        <?php endif; ?>
                    </p>
                    <?php if ($data['local']): ?>
                        <small class="text-muted d-block mt-1"><i class="bi bi-laptop me-1"></i>This is the local copy, so live-server items (HTTPS, database password) are shown as notes. Check this page again on the live site.</small>
                    <?php endif; ?>
                </div>
                <div class="fh-health-totals">
                    <?php foreach (['fail', 'warn', 'ok', 'info'] as $s): if (!$totals[$s]) continue; ?>
                        <span class="fh-health-total"><i class="bi <?= $icons[$s][0] ?> <?= $icons[$s][1] ?>" aria-hidden="true"></i> <?= $totals[$s] ?> <?= strtolower($icons[$s][2]) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach ($data['groups'] as $group => $checks):
                // Problems first within each group
                usort($checks, fn($a, $b) => array_search($a['status'], ['fail', 'warn', 'info', 'ok']) <=> array_search($b['status'], ['fail', 'warn', 'info', 'ok'])); ?>
                <div class="col-xl-6">
                    <div class="bg-light rounded p-4 h-100">
                        <h6 class="mb-3"><?= e($group) ?></h6>
                        <ul class="fh-health">
                            <?php foreach ($checks as $c): [$icon, $color, $label] = $icons[$c['status']]; ?>
                                <li class="fh-health__item fh-health__item--<?= $c['status'] ?>">
                                    <i class="bi <?= $icon ?> <?= $color ?>" aria-hidden="true"></i>
                                    <div class="flex-grow-1 min-w-0">
                                        <strong class="d-block"><span class="visually-hidden"><?= $label ?>: </span><?= e($c['title']) ?></strong>
                                        <?php if ($c['detail'] !== ''): ?><small class="text-muted fh-health__detail"><?= nl2br(e($c['detail'])) ?></small><?php endif; ?>
                                    </div>
                                    <?php if ($c['fix'] && $c['fix'][1] === 'health/clearlog'): ?>
                                        <form method="POST" action="<?= URLROOT ?>/admin/health/clearlog" class="flex-shrink-0" data-confirm="Empty the error log?">
                                            <?php csrf_input(); ?>
                                            <button type="submit" class="btn btn-sm btn-outline-dark"><?= e($c['fix'][0]) ?></button>
                                        </form>
                                    <?php elseif ($c['fix']): ?>
                                        <a href="<?= URLROOT ?>/admin/<?= e($c['fix'][1]) ?>" class="btn btn-sm btn-outline-dark flex-shrink-0"><?= e($c['fix'][0]) ?></a>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
