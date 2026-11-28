<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php
$previewLink = URLROOT . ($data['group'] === 'about' ? '/about' : '/');
$isNotifications = $data['group'] === 'notifications';
$sections = $data['def']['sections'] ?? [];
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-xl-8">
                <div class="bg-light rounded p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                        <h4 class="mb-0"><?= e($data['def']['label']) ?></h4>
                        <?php if (!$isNotifications): ?>
                            <a href="<?= $previewLink ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark"><i class="bi bi-box-arrow-up-right me-1"></i>View on site</a>
                        <?php endif; ?>
                    </div>
                    <p class="text-muted mb-4"><?= e($data['def']['intro'] ?? '') ?></p>

                    <form method="POST" enctype="multipart/form-data" autocomplete="off">
                        <?php csrf_input(); ?>
                        <?php foreach ($data['def']['fields'] as $key => $field):
                            if (isset($sections[$key])): ?>
                                <h6 class="fh-form-section"><?= e($sections[$key]) ?></h6>
                            <?php endif;
                            $value = $data['values'][$key] ?? '';
                            $error = $data['errors'][$key] ?? '';
                            include APPROOT . '/views/admin/inc/_field.php';
                        endforeach; ?>
                        <button type="submit" class="btn btn-dark px-4"><i class="bi bi-check-lg me-1"></i>Save changes</button>
                    </form>
                </div>
            </div>

            <?php if ($isNotifications):
                $emailOn = Notifier::emailConfigured();
                $tgOn = Notifier::telegramConfigured();
                $fromSecrets = array_filter(array_keys($data['def']['fields']), fn($k) => notify_setting_source($k) === 'secrets');
                ?>
                <div class="col-xl-4">
                    <div class="bg-light rounded p-4 mb-4">
                        <h6 class="mb-3">Status</h6>
                        <div class="fh-status">
                            <div>
                                <i class="bi <?= $emailOn ? 'bi-check-circle-fill text-success' : 'bi-dash-circle text-muted' ?>"></i>
                                <div><strong>Email</strong><small><?= $emailOn ? 'On, sending as ' . e(notify_setting('mail_from') ?: notify_setting('mail_username')) : 'Off, add an SMTP server' ?></small></div>
                            </div>
                            <?php if ($emailOn): ?>
                                <form method="POST" action="<?= URLROOT ?>/admin/testemail" class="m-0">
                                    <?php csrf_input(); ?>
                                    <input type="hidden" name="back" value="notifications">
                                    <button type="submit" class="btn btn-sm btn-outline-dark w-100" data-sending-label="Sending…"><i class="bi bi-send me-1"></i>Send test email</button>
                                </form>
                            <?php endif; ?>
                            <div>
                                <i class="bi <?= $tgOn ? 'bi-check-circle-fill text-success' : 'bi-dash-circle text-muted' ?>"></i>
                                <div><strong>Telegram</strong><small><?= $tgOn ? 'On' : 'Off, add a bot token and chat ID' ?></small></div>
                            </div>
                            <?php if ($tgOn): ?>
                                <form method="POST" action="<?= URLROOT ?>/admin/testtelegram" class="m-0">
                                    <?php csrf_input(); ?>
                                    <button type="submit" class="btn btn-sm btn-outline-dark w-100" data-sending-label="Sending…"><i class="bi bi-telegram me-1"></i>Send test Telegram message</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="bg-light rounded p-4">
                        <h6 class="mb-2"><i class="bi bi-shield-lock me-1"></i>Security</h6>
                        <p class="small text-muted mb-2">The SMTP password and Telegram token are encrypted before they're saved, and are never shown again after saving. Any admin can change these settings.</p>
                        <p class="small text-muted mb-0">The encryption key is in <code>app/config/app_key.php</code>. Copy it along with the database when moving servers, or re-enter the password and token afterwards.</p>
                        <?php if ($fromSecrets): ?>
                            <hr>
                            <p class="small mb-0"><strong>Still read from secrets.php:</strong> <?= e(implode(', ', $fromSecrets)) ?>. Saving a value here overrides it.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
