<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php
$type = $data['type'];
$def = $data['def'];
$items = $data['items'];
$titleKey = $def['title'];
$hasImage = isset($def['fields']['image']);
$hasIcon = isset($def['fields']['icon']);
$previewLink = URLROOT . ($type === 'principle' ? '/about' : '/');

// Small POST form for one row action
$action = function ($id, $op, $label, $class, $confirm = '') use ($type) {
    $onsubmit = $confirm ? ' onsubmit="return confirm(' . e(json_encode($confirm)) . ');"' : '';
    echo '<form action="' . URLROOT . '/admin/contentaction" method="POST" class="d-inline"' . $onsubmit . '>';
    csrf_input();
    echo '<input type="hidden" name="type" value="' . $type . '"><input type="hidden" name="id" value="' . (int) $id . '">';
    echo '<button type="submit" name="op" value="' . $op . '" class="btn btn-sm ' . $class . '" title="' . e(strip_tags($label)) . '">' . $label . '</button></form>';
};
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <div class="bg-light rounded p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h4 class="mb-1"><?= e($def['label']) ?></h4>
                    <small class="text-muted"><?= count($items) ?> <?= count($items) === 1 ? $def['single'] : $def['single'] . 's' ?> &middot; shown on the site in this order</small>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= $previewLink ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark"><i class="bi bi-box-arrow-up-right me-1"></i>View on site</a>
                    <a href="<?= URLROOT ?>/admin/content/<?= $type ?>/new" class="btn btn-sm btn-dark"><i class="bi bi-plus-lg me-1"></i>Add <?= e($def['single']) ?></a>
                </div>
            </div>

            <?php if (!$items): ?>
                <p class="text-center text-muted py-5 mb-0">Nothing here yet. Add the first <?= e($def['single']) ?> to show this section on the site.</p>
            <?php else: ?>
                <ul class="list-unstyled mb-0 fh-content-list">
                    <?php foreach ($items as $i => $it): ?>
                        <li class="<?= $it['visible'] ? '' : 'is-hidden' ?>">
                            <div class="fh-content-list__order">
                                <?php if ($i > 0) $action($it['id'], 'up', '<i class="bi bi-arrow-up"></i>', 'btn-light'); ?>
                                <?php if ($i < count($items) - 1) $action($it['id'], 'down', '<i class="bi bi-arrow-down"></i>', 'btn-light'); ?>
                            </div>
                            <?php if ($hasImage && !empty($it['image'])): ?>
                                <img src="<?= e(img_url($it['image'])) ?>" alt="" class="fh-content-list__thumb">
                            <?php elseif ($hasIcon): ?>
                                <span class="fh-content-list__icon"><i class="bi <?= icon_class($it['icon'] ?? '', 'bi-question-circle') ?>"></i></span>
                            <?php endif; ?>
                            <div class="fh-content-list__main">
                                <strong><?= e(is_array($it[$titleKey] ?? '') ? implode(', ', $it[$titleKey]) : ($it[$titleKey] ?? '')) ?></strong>
                                <?php if (!$it['visible']): ?><span class="badge bg-secondary ms-2">Hidden</span><?php endif; ?>
                                <?php if (!empty($it['featured'])): ?><span class="badge bg-danger ms-2">Featured</span><?php endif; ?>
                                <?php
                                $sub = $it['summary'] ?? $it['answer'] ?? $it['description'] ?? $it['text'] ?? $it['label'] ?? '';
                                if ($sub !== ''): ?><small class="d-block text-muted text-truncate"><?= e($sub) ?></small><?php endif; ?>
                            </div>
                            <div class="fh-content-list__actions">
                                <a href="<?= URLROOT ?>/admin/content/<?= $type ?>/edit/<?= $it['id'] ?>" class="btn btn-sm btn-outline-dark">Edit</a>
                                <?php $action($it['id'], 'toggle', $it['visible'] ? 'Hide' : 'Show', 'btn-outline-secondary'); ?>
                                <?php $action($it['id'], 'delete', '<i class="bi bi-trash"></i>', 'btn-outline-danger', 'Delete this ' . $def['single'] . ' permanently? This cannot be undone.'); ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
