<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php
$type = $data['type'];
$item = $data['item'];
$isNew = (int) $item->status === 0;
$isEnquiry = $type === 'enquiries';
$replySubject = 'Re: ' . ($isEnquiry ? 'Your enquiry ' . $item->invoice : html_entity_decode((string) $item->subject, ENT_QUOTES));
$canEmail = Notifier::emailConfigured();
$draft = $data['draft'] ?? null;
$firstName = explode(' ', trim(html_entity_decode((string) $item->name, ENT_QUOTES)))[0];
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <a href="<?= URLROOT ?>/admin/<?= $type ?>" class="d-inline-block mb-3"><i class="bi bi-arrow-left me-2"></i>Back to <?= $type ?></a>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="bg-light rounded p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h4 class="mb-1"><?= $isEnquiry ? e($item->category) : e($item->subject) ?></h4>
                            <small class="text-muted"><?= e($item->invoice) ?> &middot; <?= e(date('j M Y, g:i A', strtotime($item->date))) ?></small>
                        </div>
                        <?= stage_badge($item->stage ?? ($isNew ? 'new' : 'contacted')) ?>
                    </div>
                    <div class="fh-message"><?= nl2br(e($item->message)) ?></div>
                </div>

                <?php if ($data['replies']): ?>
                    <div class="bg-light rounded p-4 mt-4">
                        <h6 class="mb-3">Conversation</h6>
                        <ol class="fh-thread">
                            <?php foreach ($data['replies'] as $r): ?>
                                <li class="<?= $r->status === 'sent' ? '' : 'is-failed' ?>">
                                    <div class="fh-thread__meta">
                                        <strong><?= e($r->subject) ?></strong>
                                        <span><?= e(date('j M Y, g:i A', strtotime($r->created_at))) ?><?= $r->sent_by ? ' · by ' . e($r->sent_by) : '' ?></span>
                                        <?php if ($r->status === 'sent'): ?>
                                            <span class="badge bg-success-subtle text-success-emphasis">Sent</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger-emphasis" title="<?= e($r->error) ?>">Not sent</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="fh-thread__body"><?= nl2br(e($r->body)) ?></div>
                                    <?php if ($r->status !== 'sent' && $r->error): ?><small class="text-danger d-block mt-2"><?= e($r->error) ?></small><?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                <?php endif; ?>

                <div class="bg-light rounded p-4 mt-4" id="reply">
                    <h6 class="mb-3"><i class="bi bi-reply me-2"></i>Reply to <?= e($item->name) ?></h6>
                    <?php if ($canEmail): ?>
                        <form action="<?= URLROOT ?>/admin/reply" method="POST">
                            <?php csrf_input(); ?>
                            <input type="hidden" name="type" value="<?= $type ?>">
                            <input type="hidden" name="id" value="<?= (int) $item->id ?>">
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="r_to">To</label>
                                <input type="text" id="r_to" class="form-control" value="<?= e($item->name) ?> <<?= e($item->email) ?>>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="r_subject">Subject</label>
                                <input type="text" id="r_subject" name="subject" class="form-control" maxlength="200" required
                                    value="<?= e($draft['subject'] ?? $replySubject) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="r_body">Message</label>
                                <textarea id="r_body" name="body" class="form-control" rows="8" maxlength="10000" required
                                    placeholder="Hi <?= e($firstName) ?>,&#10;&#10;Thanks for reaching out…"><?= e($draft['body'] ?? '') ?></textarea>
                                <div class="form-text">Their original message is quoted below your reply. When they answer, it goes to your team inbox.</div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <?php if ($isNew): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="r_handled" name="mark_handled" value="1" checked>
                                        <label class="form-check-label" for="r_handled">Mark as handled after sending</label>
                                    </div>
                                <?php else: ?><span></span><?php endif; ?>
                                <button type="submit" class="btn btn-dark px-4" data-sending-label="Sending…"><i class="bi bi-send me-2"></i>Send reply</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <p class="text-muted mb-3">To reply from here, set up email under <?= notifications_link() ?>. Until then you can reply with your own email app.</p>
                        <a class="btn btn-outline-dark" href="mailto:<?= e($item->email) ?>?subject=<?= rawurlencode($replySubject) ?>"><i class="bi bi-envelope me-2"></i>Reply with your email app</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Pipeline stage -->
                <div class="bg-light rounded p-4 mb-4">
                    <h6 class="mb-3">Stage</h6>
                    <form action="<?= URLROOT ?>/admin/stage" method="POST" class="fh-stage-picker">
                        <?php csrf_input(); ?>
                        <input type="hidden" name="type" value="<?= $type ?>">
                        <input type="hidden" name="id" value="<?= (int) $item->id ?>">
                        <?php foreach (lead_stages() as $key => $s):
                            $current = ($item->stage ?? 'new') === $key; ?>
                            <button type="submit" name="stage" value="<?= $key ?>" class="<?= $current ? 'is-current' : '' ?>"
                                <?= $current ? 'aria-pressed="true" disabled' : 'aria-pressed="false"' ?>><?= $s['label'] ?></button>
                        <?php endforeach; ?>
                    </form>
                </div>

                <!-- Internal notes -->
                <div class="bg-light rounded p-4 mb-4" id="notes">
                    <h6 class="mb-1">Notes</h6>
                    <p class="small text-muted mb-3">Only visible to your team, never emailed.</p>
                    <form action="<?= URLROOT ?>/admin/note" method="POST" class="mb-3">
                        <?php csrf_input(); ?>
                        <input type="hidden" name="type" value="<?= $type ?>">
                        <input type="hidden" name="id" value="<?= (int) $item->id ?>">
                        <textarea name="note" class="form-control mb-2" rows="3" maxlength="5000" required placeholder="e.g. Called on Monday, sending proposal Friday"></textarea>
                        <button type="submit" class="btn btn-sm btn-dark"><i class="bi bi-plus-lg me-1"></i>Add note</button>
                    </form>
                    <?php foreach ($data['notes'] as $n): ?>
                        <div class="fh-note">
                            <div class="fh-note__meta">
                                <span><?= e($n->author ?: 'Admin') ?> · <?= e(date('j M Y, g:i A', strtotime($n->created_at))) ?></span>
                                <form action="<?= URLROOT ?>/admin/note" method="POST" class="m-0" onsubmit="return confirm('Delete this note?');">
                                    <?php csrf_input(); ?>
                                    <input type="hidden" name="type" value="<?= $type ?>">
                                    <input type="hidden" name="id" value="<?= (int) $item->id ?>">
                                    <input type="hidden" name="note_id" value="<?= (int) $n->id ?>">
                                    <button type="submit" name="op" value="delete" class="btn btn-link btn-sm p-0 text-muted" aria-label="Delete note"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                            <div class="fh-note__body"><?= nl2br(e($n->note)) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="bg-light rounded p-4 mb-4">
                    <h6 class="mb-3">From</h6>
                    <p class="mb-1"><strong><?= e($item->name) ?></strong></p>
                    <p class="mb-1"><a href="mailto:<?= e($item->email) ?>"><?= e($item->email) ?></a></p>
                    <?php if ($isEnquiry && !empty($item->phone)): ?>
                        <p class="mb-0"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', html_entity_decode($item->phone))) ?>"><?= e($item->phone) ?></a></p>
                    <?php endif; ?>
                </div>

                <div class="bg-light rounded p-4 mb-4">
                    <h6 class="mb-3">Came from</h6>
                    <?php if (empty($item->source)): ?>
                        <p class="mb-0 text-muted small">Not recorded (received before source tracking was added).</p>
                    <?php else: ?>
                        <p class="mb-1"><strong><?= e($item->source) ?></strong><?= !empty($item->medium) && $item->medium !== 'none' ? ' <span class="text-muted">· ' . e($item->medium) . '</span>' : '' ?></p>
                        <?php if (!empty($item->campaign)): ?><p class="mb-1"><span class="text-muted">Campaign:</span> <?= e($item->campaign) ?></p><?php endif; ?>
                        <?php if (!empty($item->referrer)): ?><p class="mb-1"><span class="text-muted">Referring site:</span> <?= e($item->referrer) ?></p><?php endif; ?>
                        <?php if (!empty($item->landing)): ?><p class="mb-0"><span class="text-muted">First page:</span> <?= e($item->landing) ?></p><?php endif; ?>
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
                    <a class="btn btn-dark" href="#reply" onclick="setTimeout(function(){var b=document.getElementById('r_body'); if(b) b.focus();},50)">
                        <i class="bi bi-reply me-2"></i>Reply</a>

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
