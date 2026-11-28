<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php
$type = $data['type'];
$def = $data['def'];
$item = $data['item'];
$formAction = URLROOT . '/admin/content/' . $type . ($item ? '/edit/' . (int) $item['id'] : '/new');
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <a href="<?= URLROOT ?>/admin/content/<?= $type ?>" class="d-inline-block mb-3"><i class="bi bi-arrow-left me-2"></i>Back to <?= e($def['label']) ?></a>

        <div class="row g-4">
            <div class="col-xl-8">
                <div class="bg-light rounded p-4">
                    <h4 class="mb-4"><?= e(ucfirst($data['title'])) ?></h4>

                    <form method="POST" action="<?= $formAction ?>" enctype="multipart/form-data">
                        <?php csrf_input(); ?>
                        <?php foreach ($def['fields'] as $key => $field):
                            $value = $data['values'][$key] ?? '';
                            $error = $data['errors'][$key] ?? '';
                            include APPROOT . '/views/admin/inc/_field.php';
                        endforeach; ?>

                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" role="switch" id="f_visible" name="visible" value="1" <?= $data['visible'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="f_visible">Show on the site</label>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-dark px-4"><i class="bi bi-check-lg me-1"></i><?= $item ? 'Save changes' : 'Add ' . e($def['single']) ?></button>
                            <a href="<?= URLROOT ?>/admin/content/<?= $type ?>" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
