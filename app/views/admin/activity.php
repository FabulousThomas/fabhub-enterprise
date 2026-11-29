<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php
$pageUrl = function ($page) use ($data) {
    $q = array_filter(['user' => $data['user'], 'page' => $page > 1 ? $page : ''], 'strlen');
    return URLROOT . '/admin/activity' . ($q ? '?' . http_build_query($q) : '');
};
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <div class="bg-light rounded p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h4 class="mb-1">Activity</h4>
                    <small class="text-muted">Changes made in the admin panel, newest first.</small>
                </div>
                <form method="GET" action="<?= URLROOT ?>/admin/activity" class="m-0">
                    <select name="user" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Filter by person">
                        <option value="">Everyone</option>
                        <?php foreach ($data['people'] as $p): ?>
                            <option value="<?= e($p) ?>" <?= $data['user'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <?php if (!$data['rows']): ?>
                <div class="fh-empty"><i class="bi bi-clock-history"></i>No activity yet</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 fh-inbox">
                        <thead><tr><th>When</th><th>Who</th><th>What</th><th>Details</th></tr></thead>
                        <tbody>
                            <?php foreach ($data['rows'] as $r): ?>
                                <tr>
                                    <td class="text-nowrap"><?= e(date('j M Y, g:i A', strtotime($r->created_at))) ?></td>
                                    <td class="text-nowrap"><?= e($r->user_email ?: '—') ?></td>
                                    <td><?= e($r->action) ?></td>
                                    <td class="text-muted fh-col-topic" title="<?= e($r->details) ?>"><?= e($r->details) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($data['pages'] > 1): ?>
                    <nav class="mt-4" aria-label="Pages">
                        <ul class="pagination pagination-sm justify-content-center mb-0 fh-pagination">
                            <li class="page-item <?= $data['page'] <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $pageUrl($data['page'] - 1) ?>" aria-label="Newer"><i class="bi bi-chevron-left"></i></a></li>
                            <li class="page-item disabled"><span class="page-link">Page <?= $data['page'] ?> of <?= $data['pages'] ?></span></li>
                            <li class="page-item <?= $data['page'] >= $data['pages'] ? 'disabled' : '' ?>"><a class="page-link" href="<?= $pageUrl($data['page'] + 1) ?>" aria-label="Older"><i class="bi bi-chevron-right"></i></a></li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
