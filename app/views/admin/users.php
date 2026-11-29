<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php
$err = $data['errors'];
$old = $data['old'];
$myId = (int) ($_SESSION['userid'] ?? 0);
$input = function ($name, $label, $type, $autocomplete) use ($err, $old) {
    $e = $err[$name] ?? '';
    echo '<div class="mb-3"><label class="form-label fw-semibold" for="u_' . $name . '">' . $label . '</label>';
    echo '<input type="' . $type . '" class="form-control' . ($e ? ' is-invalid' : '') . '" id="u_' . $name . '" name="' . $name . '"'
        . ($type === 'password' ? '' : ' value="' . e($old[$name] ?? '') . '"') . ' autocomplete="' . $autocomplete . '" required>';
    if ($e) echo '<div class="invalid-feedback d-block">' . e($e) . '</div>';
    echo '</div>';
};
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-xl-7">
                <div class="bg-light rounded p-4 h-100">
                    <h4 class="mb-4">Accounts</h4>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 fh-inbox">
                            <thead><tr><th>Name</th><th>Role</th><th>Added</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($data['users'] as $u): ?>
                                    <tr>
                                        <td>
                                            <strong class="d-block"><?= e($u->name) ?><?= (int) $u->id === $myId ? ' <span class="badge bg-dark ms-1">You</span>' : '' ?></strong>
                                            <small class="text-muted"><?= e($u->email) ?></small>
                                            <?php if ($u->has_2fa): ?><small class="text-success-emphasis ms-1 text-nowrap" title="Two-step login is on"><i class="bi bi-shield-check"></i> Two-step</small><?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ((int) $u->id !== $myId && isset($data['roles'][$u->role])): ?>
                                                <form method="POST" class="m-0">
                                                    <?php csrf_input(); ?>
                                                    <input type="hidden" name="op" value="role">
                                                    <input type="hidden" name="id" value="<?= (int) $u->id ?>">
                                                    <select name="role" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Role for <?= e($u->name) ?>" style="min-width:110px">
                                                        <?php foreach ($data['roles'] as $rk => $rl): ?>
                                                            <option value="<?= $rk ?>" <?= $u->role === $rk ? 'selected' : '' ?>><?= $rl ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </form>
                                            <?php else: ?>
                                                <?= e($data['roles'][$u->role] ?? ucfirst($u->role)) ?>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-nowrap"><?= e(date('j M Y', strtotime($u->created_at))) ?></td>
                                        <td class="text-end">
                                            <?php if ((int) $u->id !== $myId && $u->has_2fa): ?>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Turn off two-step login for this person? Use this if they lost their phone and recovery codes. They can set it up again under My account.');">
                                                    <?php csrf_input(); ?>
                                                    <input type="hidden" name="op" value="reset2fa">
                                                    <input type="hidden" name="id" value="<?= (int) $u->id ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="Turn off their two-step login">Reset two-step</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ((int) $u->id !== $myId): ?>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Remove <?= e(addslashes(html_entity_decode($u->name))) ?>? They will no longer be able to sign in.');">
                                                    <?php csrf_input(); ?>
                                                    <input type="hidden" name="op" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int) $u->id ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-xl-5">
                <div class="bg-light rounded p-4">
                    <h4 class="mb-1">Add a user</h4>
                    <p class="text-muted mb-4">They can sign in at <code>/users/login</code>. Share the password with them privately and ask them to change it under My account (and turn on two-step login).</p>
                    <form method="POST" autocomplete="off">
                        <?php csrf_input(); ?>
                        <input type="hidden" name="op" value="add">
                        <?php $input('name', 'Full name', 'text', 'off'); ?>
                        <?php $input('username', 'Username', 'text', 'off'); ?>
                        <?php $input('email', 'Email', 'email', 'off'); ?>
                        <?php $input('password', 'Temporary password', 'password', 'new-password'); ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="u_role">Role</label>
                            <select id="u_role" name="role" class="form-select">
                                <?php foreach ($data['roles'] as $rk => $rl): ?>
                                    <option value="<?= $rk ?>" <?= ($old['role'] ?? 'editor') === $rk ? 'selected' : '' ?>><?= $rl ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text"><strong>Editor:</strong> content, inbox and email. <strong>Admin:</strong> also users, notification settings and the activity log.</div>
                        </div>
                        <button type="submit" class="btn btn-dark px-4"><i class="bi bi-person-plus me-1"></i>Add user</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
