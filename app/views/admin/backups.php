<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php
$size = function ($bytes) {
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 1) . ' MB';
    return max(1, round($bytes / 1024)) . ' KB';
};
$last = $data['backups'][0]['time'] ?? 0;
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-xl-8">
                <div class="bg-light rounded p-4 h-100">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <h4 class="mb-1">Backups</h4>
                            <small class="text-muted">
                                <?php if ($last): ?>
                                    Last backup <?= e(date('j M Y, g:i A', $last)) ?>.
                                <?php else: ?>
                                    No backups yet.
                                <?php endif; ?>
                                A new one is made automatically each day the dashboard is used. The newest <?= Backup::KEEP ?> are kept.
                            </small>
                        </div>
                        <form method="POST" action="<?= URLROOT ?>/admin/backups/create" class="m-0">
                            <?php csrf_input(); ?>
                            <button type="submit" class="btn btn-dark"><i class="bi bi-cloud-arrow-down me-1"></i> Back up now</button>
                        </form>
                    </div>

                    <?php if (!$data['backups']): ?>
                        <div class="fh-empty"><i class="bi bi-archive"></i>No backups yet. Click "Back up now" to make the first one.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 fh-inbox">
                                <thead><tr><th>Made</th><th>Size</th><th class="text-end">Actions</th></tr></thead>
                                <tbody>
                                    <?php foreach ($data['backups'] as $i => $b): ?>
                                        <tr>
                                            <td class="text-nowrap">
                                                <?= e(date('j M Y, g:i A', $b['time'])) ?>
                                                <?php if ($i === 0): ?><span class="badge bg-success-subtle text-success-emphasis ms-1">Latest</span><?php endif; ?>
                                            </td>
                                            <td class="text-nowrap text-muted"><?= $size($b['size']) ?></td>
                                            <td class="text-end text-nowrap">
                                                <a href="<?= URLROOT ?>/admin/backups/download/<?= e($b['name']) ?>" class="btn btn-sm btn-outline-dark"><i class="bi bi-download"></i> Download</a>
                                                <?php if ($data['emailReady']): ?>
                                                    <form method="POST" action="<?= URLROOT ?>/admin/backups/email" class="d-inline">
                                                        <?php csrf_input(); ?>
                                                        <input type="hidden" name="name" value="<?= e($b['name']) ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="Email the database part to the team"><i class="bi bi-envelope"></i><span class="visually-hidden">Email a copy</span></button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="POST" action="<?= URLROOT ?>/admin/backups/delete" class="d-inline"
                                                    onsubmit="return confirm('Delete this backup? This cannot be undone.');">
                                                    <?php csrf_input(); ?>
                                                    <input type="hidden" name="name" value="<?= e($b['name']) ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i><span class="visually-hidden">Delete</span></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="bg-light rounded p-4 mb-4">
                    <h6 class="mb-2">Keep a copy off the server</h6>
                    <p class="text-muted small">Backups stored on the same server are lost if the server is. Download one now and then, or have a copy emailed each day.</p>
                    <form method="POST" action="<?= URLROOT ?>/admin/backups/settings" class="m-0">
                        <?php csrf_input(); ?>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="backupEmail" name="backup_email" value="1"
                                <?= $data['emailOn'] ? 'checked' : '' ?> <?= $data['emailReady'] ? '' : 'disabled' ?>>
                            <label class="form-check-label" for="backupEmail">Email the database to the team after each automatic backup</label>
                        </div>
                        <?php if (!$data['emailReady']): ?>
                            <p class="small text-warning-emphasis mb-2">Set up email under <a href="<?= URLROOT ?>/admin/site/notifications">Notifications</a> first.</p>
                        <?php else: ?>
                            <button type="submit" class="btn btn-sm btn-outline-dark">Save</button>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="bg-light rounded p-4">
                    <h6 class="mb-2">What's in a backup</h6>
                    <ul class="small text-muted ps-3 mb-3">
                        <li>The whole database: enquiries, messages, notes, content, blog posts, settings and accounts</li>
                        <li>All images uploaded through the dashboard</li>
                    </ul>
                    <h6 class="mb-2">Restoring</h6>
                    <p class="small text-muted mb-0">Unzip the backup. Import <code>database.sql</code> in phpMyAdmin, and copy the <code>uploads</code> folder to <code>public/assets/img/uploads</code>. The zip includes these steps in README.txt.</p>
                </div>
            </div>
        </div>
    </div>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
