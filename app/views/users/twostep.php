<?php
$authSide = 'One more step.';
require APPROOT . '/views/users/_auth_top.php';
?>

<form action="<?= URLROOT ?>/users/twostep" method="POST" class="fh-auth__form">
    <?php csrf_input(); ?>

    <div class="mb-4">
        <label for="twostepCode">Code</label>
        <input type="text" name="code" id="twostepCode" class="form-control fh-code-input" placeholder="123 456"
            inputmode="numeric" autocomplete="one-time-code" maxlength="20" required autofocus>
        <div class="form-text">Lost your phone? Enter one of your recovery codes instead (like <code>7f3a1-91c2b</code>).</div>
    </div>

    <button type="submit" class="fh-btn fh-btn--primary w-100 border-0">
        Verify <i class="bi bi-shield-check"></i>
    </button>
    <p class="fh-auth__switch"><a href="<?= URLROOT ?>/users/login">Use a different account</a></p>
</form>

<?php require APPROOT . '/views/users/_auth_bottom.php'; ?>
