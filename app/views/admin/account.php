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
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="bg-light rounded p-4">
                    <h4 class="mb-1">My password</h4>
                    <p class="text-muted mb-4">Signed in as <?= e($_SESSION['email'] ?? '') ?></p>
                    <form method="POST">
                        <?php csrf_input(); ?>
                        <?php $field('current_password', 'Current password', 'current-password'); ?>
                        <?php $field('new_password', 'New password', 'new-password'); ?>
                        <div class="form-text mt-n2 mb-3">At least 8 characters. A short sentence is easy to remember and hard to guess.</div>
                        <?php $field('confirm_password', 'Confirm new password', 'new-password'); ?>
                        <button type="submit" class="btn btn-dark px-4 mt-2">Change password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
