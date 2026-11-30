<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php
$err = $data['errors'];
$field = function ($name, $label, $autocomplete) use ($err) {
    $e = $err[$name] ?? '';
    echo '<div class="mb-3"><label class="form-label fw-semibold" for="' . $name . '">' . $label . '</label>';
    echo '<input type="password" class="form-control' . ($e ? ' is-invalid' : '') . '" id="' . $name . '" name="' . $name . '" autocomplete="' . $autocomplete . '" required>';
    if ($e) echo '<div class="invalid-feedback d-block">' . e($e) . '</div>';
    echo '</div>';
};
// Secret shown in groups of four, easier to type into an app by hand
$grouped = trim(chunk_split($data['setupSecret'], 4, ' '));
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="bg-light rounded p-4 h-100">
                    <h4 class="mb-1">Password</h4>
                    <p class="text-muted mb-4">Signed in as <?= e($_SESSION['email'] ?? '') ?></p>
                    <form method="POST" action="<?= URLROOT ?>/admin/account">
                        <?php csrf_input(); ?>
                        <?php $field('current_password', 'Current password', 'current-password'); ?>
                        <?php $field('new_password', 'New password', 'new-password'); ?>
                        <div class="form-text mt-n2 mb-3">At least 8 characters. A short sentence is easy to remember and hard to guess.</div>
                        <?php $field('confirm_password', 'Confirm new password', 'new-password'); ?>
                        <button type="submit" class="btn btn-dark px-4 mt-2">Change password</button>
                    </form>

                    <hr class="my-4">
                    <h6 class="mb-1">Signed in somewhere else?</h6>
                    <p class="text-muted small mb-3">Changing your password signs out your other devices automatically. You can also do it on its own, e.g. after using a shared computer.</p>
                    <form method="POST" action="<?= URLROOT ?>/admin/signout" data-confirm="Sign out every other device signed in to your account?">
                        <?php csrf_input(); ?>
                        <button type="submit" class="btn btn-outline-dark btn-sm"><i class="bi bi-box-arrow-right me-1"></i> Sign out other devices</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="bg-light rounded p-4 h-100" id="twostep">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <h4 class="mb-0">Two-step login</h4>
                        <?php if ($data['totpOn']): ?>
                            <span class="badge bg-success-subtle text-success-emphasis"><i class="bi bi-shield-check"></i> On</span>
                        <?php else: ?>
                            <span class="badge bg-secondary-subtle text-secondary-emphasis">Off</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($data['newCodes']): ?>
                        <div class="alert alert-warning mt-3">
                            <strong>Save these recovery codes now.</strong> Each one lets you sign in once if you lose your phone. They won't be shown again.
                            <div class="fh-recovery my-3" id="recoveryCodes">
                                <?php foreach ($data['newCodes'] as $c): ?><code><?= e($c) ?></code><?php endforeach; ?>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-copy="#recoveryCodes"><i class="bi bi-clipboard"></i> Copy</button>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-print><i class="bi bi-printer"></i> Print</button>
                        </div>
                    <?php endif; ?>

                    <?php if ($data['totpOn']): ?>
                        <p class="text-muted">When you sign in, you'll enter a code from your authenticator app after your password.
                            You have <strong><?= (int) $data['recoveryLeft'] ?></strong> unused recovery code<?= $data['recoveryLeft'] === 1 ? '' : 's' ?>.</p>

                        <form method="POST" class="mb-3" action="<?= URLROOT ?>/admin/twostep/codes">
                            <?php csrf_input(); ?>
                            <label class="form-label fw-semibold" for="pwCodes">Make new recovery codes</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="pwCodes" name="password" placeholder="Your password" autocomplete="current-password" required>
                                <button type="submit" class="btn btn-outline-dark">New codes</button>
                            </div>
                        </form>
                        <form method="POST" action="<?= URLROOT ?>/admin/twostep/disable" data-confirm="Turn off two-step login? Your account will be protected by your password only.">
                            <?php csrf_input(); ?>
                            <label class="form-label fw-semibold" for="pwOff">Turn off two-step login</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="pwOff" name="password" placeholder="Your password" autocomplete="current-password" required>
                                <button type="submit" class="btn btn-outline-danger">Turn off</button>
                            </div>
                        </form>

                    <?php elseif ($data['setupSecret']): ?>
                        <ol class="fh-steps-list mt-3">
                            <li>Open an authenticator app on your phone (Google Authenticator, Microsoft Authenticator, Authy, 1Password…).</li>
                            <li>Add an account and scan this code:
                                <div class="fh-qr my-3" id="totpQr" data-uri="<?= e($data['setupUri']) ?>" role="img" aria-label="QR code for your authenticator app"></div>
                                <small class="text-muted d-block">Can't scan it? Enter this key instead:</small>
                                <code class="fh-secret" id="totpKey"><?= e($grouped) ?></code>
                                <button type="button" class="btn btn-sm btn-link px-1" data-copy="#totpKey" aria-label="Copy key"><i class="bi bi-clipboard"></i></button>
                                <a href="<?= e($data['setupUri']) ?>" class="d-lg-none small d-block mt-1">Open in authenticator app on this phone</a>
                            </li>
                            <li>Enter the 6-digit code the app shows:</li>
                        </ol>
                        <form method="POST" action="<?= URLROOT ?>/admin/twostep/confirm" class="d-flex gap-2 align-items-start">
                            <?php csrf_input(); ?>
                            <input type="text" class="form-control fh-code" name="code" inputmode="numeric" autocomplete="one-time-code" placeholder="123456" maxlength="7" required aria-label="6-digit code" style="max-width:160px">
                            <button type="submit" class="btn btn-dark">Turn on</button>
                        </form>
                        <form method="POST" action="<?= URLROOT ?>/admin/twostep/cancel" class="mt-2">
                            <?php csrf_input(); ?>
                            <button type="submit" class="btn btn-link btn-sm px-0 text-muted">Cancel</button>
                        </form>

                    <?php else: ?>
                        <p class="text-muted">Protect your account even if someone learns your password: after signing in, you'll also enter a 6-digit code from an app on your phone.</p>
                        <form method="POST" action="<?= URLROOT ?>/admin/twostep/start">
                            <?php csrf_input(); ?>
                            <button type="submit" class="btn btn-dark"><i class="bi bi-shield-lock me-1"></i> Set up two-step login</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($data['setupSecret']): ?>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script nonce="<?= csp_nonce() ?>">
            (function () {
                var el = document.getElementById('totpQr');
                if (!el || typeof QRCode === 'undefined') { if (el) el.hidden = true; return; }
                new QRCode(el, { text: el.getAttribute('data-uri'), width: 176, height: 176, correctLevel: QRCode.CorrectLevel.M });
            })();
        </script>
    <?php endif; ?>
    <script nonce="<?= csp_nonce() ?>">
        document.querySelectorAll('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var src = document.querySelector(btn.getAttribute('data-copy'));
                var text = src.id === 'recoveryCodes'
                    ? Array.prototype.map.call(src.querySelectorAll('code'), function (c) { return c.textContent; }).join('\n')
                    : src.textContent.replace(/\s+/g, '');
                if (navigator.clipboard) navigator.clipboard.writeText(text).then(function () {
                    var icon = btn.querySelector('i');
                    if (icon) { icon.className = 'bi bi-check2'; setTimeout(function () { icon.className = 'bi bi-clipboard'; }, 1500); }
                });
            });
        });
    </script>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
