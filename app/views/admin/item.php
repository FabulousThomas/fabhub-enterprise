<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php
$type = $data['type'];
$item = $data['item'];
$isNew = (int) $item->status === 0;
$isEnquiry = $type === 'enquiries';
$replySubject = 'Re: ' . ($isEnquiry ? 'Your enquiry ' . $item->invoice : html_entity_decode((string) $item->subject, ENT_QUOTES));
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <a href="<?= URLROOT ?>/admin/<?= $type ?>" class="d-inline-block mb-3"><i class="bi bi-arrow-left me-2"></i>Back to <?= $type ?></a>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="bg-light rounded p-4 h-100">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h4 class="mb-1"><?= $isEnquiry ? e($item->category) : e($item->subject) ?></h4>
                            <small class="text-muted"><?= e($item->invoice) ?> &middot; <?= e(date('j M Y, g:i A', strtotime($item->date))) ?></small>
                        </div>
                        <span class="badge rounded-pill <?= $isNew ? 'bg-danger' : 'bg-secondary' ?>"><?= $isNew ? 'New' : 'Handled' ?></span>
                    </div>
                    <div class="fh-message"><?= nl2br(e($item->message)) ?></div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="bg-light rounded p-4 mb-4">
                    <h6 class="mb-3">From</h6>
                    <p class="mb-1"><strong><?= e($item->name) ?></strong></p>
                    <p class="mb-1"><a href="mailto:<?= e($item->email) ?>"><?= e($item->email) ?></a></p>
                    <?php if ($isEnquiry && !empty($item->phone)): ?>
                        <p class="mb-0"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', html_entity_decode($item->phone))) ?>"><?= e($item->phone) ?></a></p>
                    <?php endif; ?>
                </div>

                <?php if ($isEnquiry && (!empty($item->budget) || !empty($item->timeline))): ?>
                    <div class="bg-light rounded p-4 mb-4">
                        <h6 class="mb-3">Project</h6>
                        <?php if (!empty($item->budget)): ?><p class="mb-1"><span class="text-muted">Budget:</span> <?= e($item->budget) ?></p><?php endif; ?>
                        <?php if (!empty($item->timeline)): ?><p class="mb-0"><span class="text-muted">Timeline:</span> <?= e($item->timeline) ?></p><?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="bg-light rounded p-4 d-grid gap-2">
                    <a class="btn btn-dark"
                        href="mailto:<?= e($item->email) ?>?subject=<?= rawurlencode($replySubject) ?>">
                        <i class="bi bi-reply me-2"></i>Reply by email</a>

                    <form action="<?= URLROOT ?>/admin/update" method="POST" class="d-grid">
                        <?php csrf_input(); ?>
                        <input type="hidden" name="type" value="<?= $type ?>">
                        <input type="hidden" name="id" value="<?= (int) $item->id ?>">
                        <?php if ($isNew): ?>
                            <button type="submit" name="op" value="handled" class="btn btn-success"><i class="bi bi-check-lg me-2"></i>Mark as handled</button>
                        <?php else: ?>
                            <button type="submit" name="op" value="reopen" class="btn btn-outline-dark"><i class="bi bi-arrow-counterclockwise me-2"></i>Mark as new</button>
                        <?php endif; ?>
                    </form>

                    <form action="<?= URLROOT ?>/admin/update" method="POST" class="d-grid"
                        onsubmit="return confirm('Delete this <?= $isEnquiry ? 'enquiry' : 'message' ?> permanently? This cannot be undone.');">
                        <?php csrf_input(); ?>
                        <input type="hidden" name="type" value="<?= $type ?>">
                        <input type="hidden" name="id" value="<?= (int) $item->id ?>">
                        <button type="submit" name="op" value="delete" class="btn btn-outline-danger"><i class="bi bi-trash me-2"></i>Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
