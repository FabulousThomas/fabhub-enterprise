<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php
$v = $data['values'];
$err = $data['errors'];
$canEmail = Notifier::emailConfigured();
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-xl-7">
                <div class="bg-light rounded p-4">
                    <h4 class="mb-1">Send an email</h4>
                    <p class="text-muted mb-4">Sent from your website's email address. Replies come back to your team inbox.</p>

                    <?php if (!$canEmail): ?>
                        <div class="alert alert-warning mb-0">
                            Email isn't set up yet. Add your SMTP details under
                            <a href="<?= URLROOT ?>/admin/site/notifications">Site › Notifications</a>, then come back here.
                        </div>
                    <?php else: ?>
                        <form method="POST" action="<?= URLROOT ?>/admin/compose">
                            <?php csrf_input(); ?>
                            <div class="row g-3">
                                <div class="col-md-7">
                                    <label class="form-label fw-semibold" for="c_to">To <span class="text-danger">*</span></label>
                                    <input type="email" id="c_to" name="to" class="form-control<?= isset($err['to']) ? ' is-invalid' : '' ?>"
                                        value="<?= e($v['to']) ?>" placeholder="client@company.com" maxlength="255" required>
                                    <?php if (isset($err['to'])): ?><div class="invalid-feedback d-block"><?= e($err['to']) ?></div><?php endif; ?>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label fw-semibold" for="c_name">Their name</label>
                                    <input type="text" id="c_name" name="name" class="form-control" value="<?= e($v['name']) ?>" maxlength="150" placeholder="Optional">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold" for="c_subject">Subject <span class="text-danger">*</span></label>
                                    <input type="text" id="c_subject" name="subject" class="form-control" value="<?= e($v['subject']) ?>" maxlength="200" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold" for="c_body">Message <span class="text-danger">*</span></label>
                                    <textarea id="c_body" name="body" class="form-control" rows="10" maxlength="10000" required><?= e($v['body']) ?></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-dark px-4" data-sending-label="Sending…"><i class="bi bi-send me-2"></i>Send email</button>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-xl-5">
                <div class="bg-light rounded p-4">
                    <h6 class="mb-3">Recently sent</h6>
                    <?php if (!$data['sent']): ?>
                        <div class="fh-empty py-4"><i class="bi bi-send"></i>Nothing sent from the dashboard yet</div>
                    <?php else: ?>
                        <ul class="list-unstyled mb-0 fh-sent">
                            <?php foreach ($data['sent'] as $m):
                                $link = $m->item_type ? URLROOT . '/admin/item/' . e($m->item_type) . '/' . (int) $m->item_id . '#reply' : ''; ?>
                                <li>
                                    <div class="d-flex justify-content-between gap-2">
                                        <strong class="text-truncate"><?= e($m->to_name ?: $m->to_email) ?></strong>
                                        <small class="text-muted text-nowrap"><?= e(date('j M, g:i A', strtotime($m->created_at))) ?></small>
                                    </div>
                                    <div class="text-truncate"><?= e($m->subject) ?></div>
                                    <small class="text-muted">
                                        <?= $m->status === 'sent' ? '<span class="text-success">Sent</span>' : '<span class="text-danger">Not sent</span>' ?>
                                        <?= $m->sent_by ? ' · by ' . e($m->sent_by) : '' ?>
                                        <?php if ($link): ?> · <a href="<?= $link ?>"><?= $m->item_type === 'enquiries' ? 'View enquiry' : 'View message' ?></a><?php endif; ?>
                                    </small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
