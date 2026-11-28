<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php $previewLink = URLROOT . ($data['group'] === 'about' ? '/about' : '/'); ?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <div class="row g-4">
            <div class="col-xl-8">
                <div class="bg-light rounded p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                        <h4 class="mb-0"><?= e($data['def']['label']) ?></h4>
                        <a href="<?= $previewLink ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark"><i class="bi bi-box-arrow-up-right me-1"></i>View on site</a>
                    </div>
                    <p class="text-muted mb-4"><?= e($data['def']['intro'] ?? '') ?></p>

                    <form method="POST" enctype="multipart/form-data">
                        <?php csrf_input(); ?>
                        <?php foreach ($data['def']['fields'] as $key => $field):
                            $value = $data['values'][$key] ?? '';
                            $error = $data['errors'][$key] ?? '';
                            include APPROOT . '/views/admin/inc/_field.php';
                        endforeach; ?>
                        <button type="submit" class="btn btn-dark px-4"><i class="bi bi-check-lg me-1"></i>Save changes</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
