<?php
$authSide = 'It happens to everyone.';
require APPROOT . '/views/users/_auth_top.php';
?>

<?php if ($data['sent']): ?>
    <div class="alert alert-success">
        If <strong><?= e($data['email']) ?></strong> belongs to an account, a link to choose a new password is on its way.
        It expires in 60 minutes. Check your spam folder if it doesn't arrive in a few minutes.
    </div>
    <p class="fh-auth__switch"><a href="<?= URLROOT ?>/users/login"><i class="bi bi-arrow-left"></i> Back to sign in</a></p>
<?php else: ?>
    <form action="<?= URLROOT ?>/users/forgot" method="POST" class="fh-auth__form">
        <?php csrf_input(); ?>

        <div class="mb-4">
            <label for="forgotEmail">Email</label>
            <input type="email" name="email" id="forgotEmail" class="form-control" placeholder="you@company.com"
                value="<?= e($data['email']) ?>" autocomplete="email" required autofocus>
        </div>

        <button type="submit" class="fh-btn fh-btn--primary w-100 border-0">
            Send reset link <i class="bi bi-envelope"></i>
        </button>
        <p class="fh-auth__switch"><a href="<?= URLROOT ?>/users/login">Remembered it? Sign in</a></p>
    </form>
<?php endif; ?>

<?php require APPROOT . '/views/users/_auth_bottom.php'; ?>
