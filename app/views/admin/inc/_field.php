<?php
/*
 * One form field, driven by its definition in app/config/content.php.
 * Expects: $key, $field (definition), $value (current value), $error (string or '').
 * Inputs are named f[key]; image uploads are named img_key.
 */
$id = 'f_' . $key;
$type = $field['type'];
$invalid = $error ? ' is-invalid' : '';
$required = !empty($field['required']);
?>
<div class="mb-4">
    <?php if ($type === 'checkbox'): ?>
        <div class="form-check form-switch">
            <input type="hidden" name="f[<?= $key ?>]" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="<?= $id ?>" name="f[<?= $key ?>]" value="1" <?= $value === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="<?= $id ?>"><?= e($field['label']) ?></label>
        </div>
    <?php else: ?>
        <label class="form-label fw-semibold" for="<?= $id ?>"><?= e($field['label']) ?><?= $required ? ' <span class="text-danger">*</span>' : '' ?></label>

        <?php if ($type === 'textarea'): ?>
            <textarea class="form-control<?= $invalid ?>" id="<?= $id ?>" name="f[<?= $key ?>]" rows="<?= (int) ($field['rows'] ?? 4) ?>"><?= e($value) ?></textarea>

        <?php elseif ($type === 'tags'): ?>
            <input type="text" class="form-control<?= $invalid ?>" id="<?= $id ?>" name="f[<?= $key ?>]" value="<?= e(is_array($value) ? implode(', ', $value) : $value) ?>">

        <?php elseif ($type === 'icon'): ?>
            <div class="input-group">
                <span class="input-group-text fs-5" aria-hidden="true"><i class="bi <?= e(icon_class((string) $value, 'bi-question-circle')) ?>" data-icon-preview="<?= $id ?>"></i></span>
                <input type="text" class="form-control<?= $invalid ?>" id="<?= $id ?>" name="f[<?= $key ?>]" value="<?= e($value) ?>"
                    placeholder="bi-stars" list="fh-icon-list" data-icon-input>
            </div>
            <div class="form-text">Any <a href="https://icons.getbootstrap.com/" target="_blank" rel="noopener">Bootstrap Icons</a> name, e.g. <code>bi-cloud</code>.</div>

        <?php elseif ($type === 'image'): ?>
            <?php if ($value): ?>
                <div class="mb-2"><img src="<?= e(img_url($value)) ?>" alt="" class="fh-admin-thumb"></div>
            <?php endif; ?>
            <input type="file" class="form-control<?= $invalid ?>" id="<?= $id ?>" name="img_<?= $key ?>" accept="image/png,image/jpeg,image/webp,image/gif">
            <div class="form-text"><?= $value ? 'Choose a file only to replace the current image. ' : '' ?>PNG, JPG, WebP or GIF, up to 5 MB. Converted to WebP automatically.</div>

        <?php else: ?>
            <input type="<?= in_array($type, ['url', 'email', 'tel'], true) ? $type : 'text' ?>" class="form-control<?= $invalid ?>"
                id="<?= $id ?>" name="f[<?= $key ?>]" value="<?= e($value) ?>">
        <?php endif; ?>

        <?php if ($error): ?><div class="invalid-feedback d-block"><?= e($error) ?></div><?php endif; ?>
    <?php endif; ?>
    <?php if (!empty($field['help'])): ?><div class="form-text"><?= e($field['help']) ?></div><?php endif; ?>
</div>
