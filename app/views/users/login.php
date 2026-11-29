<?php
$authSide = 'Welcome back.';
require APPROOT . '/views/users/_auth_top.php';
?>

<form action="<?= URLROOT ?>/users/login" method="POST" class="fh-auth__form">
    <?php csrf_input(); ?>

    <div class="mb-3">
        <label for="loginEmail">Email</label>
        <input type="email" name="email" id="loginEmail" class="form-control" placeholder="you@company.com"
            value="<?= $data['email'] ?? '' ?>" autocomplete="email" required autofocus>
    </div>

    <div class="mb-4">
        <div class="d-flex justify-content-between align-items-baseline">
            <label for="loginPassword">Password</label>
            <a href="<?= URLROOT ?>/users/forgot" class="fh-auth__link">Forgot password?</a>
        </div>
        <input type="password" name="password" id="loginPassword" class="form-control" placeholder="Your password"
            autocomplete="current-password" required>
    </div>

    <button type="submit" name="btnLogin" class="fh-btn fh-btn--primary w-100 border-0">
        Sign in <i class="bi bi-arrow-right"></i>
    </button>
</form>

<?php require APPROOT . '/views/users/_auth_bottom.php'; ?>
