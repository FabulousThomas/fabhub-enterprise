<?php
$authSide = 'Fresh start.';
require APPROOT . '/views/users/_auth_top.php';
$err = $data['errors'];
?>

<?php if (!$data['valid']): ?>
    <div class="alert alert-warning">This link has expired or was already used. Reset links work once, for 60 minutes.</div>
    <a href="<?= URLROOT ?>/users/forgot" class="fh-btn fh-btn--primary w-100 border-0 justify-content-center">Send a new link</a>
<?php else: ?>
    <form action="<?= URLROOT ?>/users/reset/<?= e($data['token']) ?>" method="POST" class="fh-auth__form">
        <?php csrf_input(); ?>

        <div class="mb-3">
            <label for="newPassword">New password</label>
            <input type="password" name="new_password" id="newPassword" class="form-control<?= isset($err['new_password']) ? ' is-invalid' : '' ?>"
                autocomplete="new-password" minlength="8" required autofocus>
            <div class="form-text">At least 8 characters. A short sentence is easy to remember and hard to guess.</div>
        </div>
        <div class="mb-4">
            <label for="confirmPassword">Confirm new password</label>
            <input type="password" name="confirm_password" id="confirmPassword" class="form-control<?= isset($err['confirm_password']) ? ' is-invalid' : '' ?>"
                autocomplete="new-password" minlength="8" required>
        </div>

        <button type="submit" class="fh-btn fh-btn--primary w-100 border-0">
            Save new password <i class="bi bi-check2"></i>
        </button>
    </form>
<?php endif; ?>

<?php require APPROOT . '/views/users/_auth_bottom.php'; ?>
