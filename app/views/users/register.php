<?php
$authSide = 'Create your account.';
require APPROOT . '/views/users/_auth_top.php';

// Render one input with its validation message
function fh_auth_field($data, $name, $label, $type, $placeholder, $autocomplete)
{
    $err = $data[$name . '_err'] ?? '';
    $value = $type === 'password' ? '' : ($data[$name] ?? '');
    ?>
    <div class="mb-3">
        <label for="reg_<?= $name ?>"><?= $label ?></label>
        <input type="<?= $type ?>" name="<?= $name ?>" id="reg_<?= $name ?>"
            class="form-control <?= $err ? 'is-invalid' : '' ?>" placeholder="<?= $placeholder ?>"
            value="<?= $value ?>" autocomplete="<?= $autocomplete ?>" required>
        <?php if ($err): ?><div class="invalid-feedback"><?= $err ?></div><?php endif; ?>
    </div>
    <?php
}
?>

<form action="<?= URLROOT ?>/users/register" method="POST" class="fh-auth__form" novalidate>
    <?php csrf_input(); ?>

    <?php fh_auth_field($data, 'name', 'Full name', 'text', 'Ada Lovelace', 'name'); ?>
    <?php fh_auth_field($data, 'username', 'Username', 'text', 'ada', 'username'); ?>
    <?php fh_auth_field($data, 'email', 'Email', 'email', 'you@company.com', 'email'); ?>
    <?php fh_auth_field($data, 'password', 'Password', 'password', 'At least 8 characters', 'new-password'); ?>

    <button type="submit" class="fh-btn fh-btn--primary w-100 border-0 mt-2">
        Create account <i class="bi bi-arrow-right"></i>
    </button>

    <p class="fh-auth__switch">Already have an account? <a href="<?= URLROOT ?>/users/login">Sign in</a></p>
</form>

<?php require APPROOT . '/views/users/_auth_bottom.php'; ?>
