<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php
$st = $data['stats'];
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$newTotal = $st['newEnquiries'] + $st['newMessages'];
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <div class="mb-4">
            <h4 class="mb-1"><?= $greeting ?></h4>
            <p class="text-muted mb-0">
                <?= $newTotal
                    ? 'You have <strong class="text-dark">' . $newTotal . ' new</strong> ' . ($newTotal === 1 ? 'item' : 'items') . ' waiting in your inbox.'
                    : 'Your inbox is all caught up.' ?>
            </p>
        </div>

        <div class="fh-mailbox bg-light rounded p-3 mb-4 d-flex flex-wrap align-items-center gap-3">
            <i class="bi <?= Notifier::emailConfigured() ? 'bi-envelope-check text-success' : 'bi-envelope-exclamation text-warning' ?> fs-4"></i>
            <div class="flex-grow-1">
                <?php if (Notifier::emailConfigured()): ?>
                    <strong class="d-block">Email notifications are on</strong>
                    <small class="text-muted">New enquiries and messages are emailed to your team<?= notify_setting('mail_send_receipt') === '1' ? ', and visitors get a receipt' : '' ?>.</small>
                <?php else: ?>
                    <strong class="d-block">Email notifications are off</strong>
                    <small class="text-muted">Add your SMTP details under <?= notifications_link() ?> to get new leads by email.</small>
                <?php endif; ?>
            </div>
            <?php if (Notifier::emailConfigured() && isAdmin()): ?>
                <form method="POST" action="<?= URLROOT ?>/admin/testemail" class="m-0">
                    <?php csrf_input(); ?>
                    <button type="submit" class="btn btn-sm btn-outline-dark"><i class="bi bi-send me-1"></i>Send test email</button>
                </form>
            <?php endif; ?>
        </div>

        <?php
        $todo = [];
        if (!$data['twostepOn']) {
            $todo[] = ['account#twostep', 'bi-shield-lock', 'Turn on two-step login', 'Protects your account even if your password leaks.'];
        }
        if ($data['lastBackup'] !== null && time() - $data['lastBackup'] > 3 * 86400) {
            $todo[] = ['backups', 'bi-archive', $data['lastBackup'] ? 'No backup for ' . floor((time() - $data['lastBackup']) / 86400) . ' days' : 'Make your first backup', 'Keep a copy of your leads and content.'];
        }
        ?>
        <?php if ($todo): ?>
            <div class="fh-todo mb-4">
                <?php foreach ($todo as [$link, $icon, $title, $text]): ?>
                    <a href="<?= URLROOT ?>/admin/<?= $link ?>" class="fh-todo__item">
                        <i class="bi <?= $icon ?>" aria-hidden="true"></i>
                        <span><strong class="d-block"><?= e($title) ?></strong><small><?= e($text) ?></small></span>
                        <i class="bi bi-chevron-right ms-auto" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="row g-3 mb-4">
            <?php
            $cards = [
                ['enquiries?status=new', 'bi-file-earmark-text', $st['newEnquiries'], 'New enquiries', false],
                ['messages?status=new', 'bi-envelope', $st['newMessages'], 'New messages', false],
                ['enquiries', 'bi-calendar3', $st['monthEnquiries'], 'Enquiries, last 30 days', true],
                ['messages', 'bi-chat-left-text', $st['monthMessages'], 'Messages, last 30 days', true],
            ];
            foreach ($cards as [$link, $icon, $value, $label, $ink]): ?>
                <div class="col-sm-6 col-xl-3">
                    <a href="<?= URLROOT ?>/admin/<?= $link ?>" class="fh-kpi">
                        <span class="fh-kpi__icon<?= $ink ? ' fh-kpi__icon--ink' : '' ?>"><i class="bi <?= $icon ?>"></i></span>
                        <span>
                            <span class="fh-kpi__value d-block"><?= (int) $value ?></span>
                            <span class="fh-kpi__label"><?= $label ?></span>
                        </span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="bg-light rounded p-4 mb-4">
            <h6 class="mb-3">Quick actions</h6>
            <div class="fh-quick">
                <a href="<?= URLROOT ?>/admin/compose"><i class="bi bi-send"></i>Send an email</a>
                <a href="<?= URLROOT ?>/admin/content/portfolio/new"><i class="bi bi-plus-circle"></i>Add a project</a>
                <a href="<?= URLROOT ?>/admin/content/faq/new"><i class="bi bi-question-circle"></i>Add an FAQ</a>
                <a href="<?= URLROOT ?>/admin/site/home"><i class="bi bi-house"></i>Edit home page</a>
                <a href="<?= URLROOT ?>/admin/site/contact"><i class="bi bi-telephone"></i>Contact details</a>
                <a href="<?= URLROOT ?>/admin/site/sections"><i class="bi bi-toggles"></i>Show/hide sections</a>
                <a href="<?= URLROOT ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i>View site</a>
            </div>
        </div>

        <?php if ($data['sources']):
            $maxSource = max(array_map(fn($r) => (int) $r->total, $data['sources'])); ?>
            <div class="bg-light rounded p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="mb-0">Where leads come from <small class="text-muted fw-normal">· last 90 days</small></h6>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 fh-sources">
                        <thead><tr><th>Source</th><th class="w-50"><span class="visually-hidden">Share</span></th><th class="text-end">Enquiries</th><th class="text-end">Messages</th><th class="text-end">Won</th></tr></thead>
                        <tbody>
                            <?php foreach ($data['sources'] as $r):
                                $label = $r->source !== '' ? $r->source : 'Not recorded'; ?>
                                <tr>
                                    <td class="text-nowrap">
                                        <?php if ($r->source !== ''): ?>
                                            <a href="<?= URLROOT ?>/admin/enquiries?<?= e(http_build_query(['source' => $r->source])) ?>" class="text-reset text-decoration-none fw-semibold"><?= e($label) ?></a>
                                        <?php else: ?>
                                            <span class="text-muted"><?= e($label) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><div class="fh-bar" role="presentation"><span style="width: <?= round((int) $r->total / $maxSource * 100) ?>%"></span></div></td>
                                    <td class="text-end"><?= (int) $r->enquiries ?></td>
                                    <td class="text-end"><?= (int) $r->messages ?></td>
                                    <td class="text-end"><?= (int) $r->won ? '<strong class="text-success">' . (int) $r->won . '</strong>' : '<span class="text-muted">0</span>' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="small text-muted mb-0 mt-2">Tip: add <code>?utm_source=linkedin&amp;utm_campaign=launch</code> to links you share, so they show up here by name.</p>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <?php foreach ([['enquiries', 'Recent enquiries', $data['recentEnquiries'], 'Category'], ['messages', 'Recent messages', $data['recentMessages'], 'Subject']] as [$type, $heading, $rows, $topicLabel]): ?>
                <div class="col-12">
                    <div class="bg-light rounded p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="mb-0"><?= $heading ?></h6>
                            <a href="<?= URLROOT ?>/admin/<?= $type ?>" class="small fw-semibold">View all <i class="bi bi-arrow-right"></i></a>
                        </div>
                        <?php if ($rows): ?>
                            <div class="table-responsive">
                                <table class="table align-middle mb-0 fh-inbox">
                                    <thead>
                                        <tr><th>Date</th><th>From</th><th><?= $topicLabel ?></th><th>Stage</th><th></th></tr>
                                    </thead>
                                    <tbody>
                                        <?php $selectable = false; foreach ($rows as $row) include APPROOT . '/views/admin/inc/_inbox_row.php'; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="fh-empty"><i class="bi bi-inbox"></i>Nothing here yet</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
