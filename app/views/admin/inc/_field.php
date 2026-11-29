<?php
/*
 * One form field, driven by its definition in app/config/content.php.
 * Expects: $key, $field (definition), $value (current value), $error (string or '').
 * Inputs are named f[key]; image uploads are named img_key.
 * Its own variables are prefixed with $f... so it never overwrites the including page's variables.
 */
$fId = 'f_' . $key;
$fType = $field['type'];
$fInvalid = $error ? ' is-invalid' : '';
$fRequired = !empty($field['required']);
?>
<div class="mb-4">
    <?php if ($fType === 'checkbox'): ?>
        <div class="form-check form-switch">
            <input type="hidden" name="f[<?= $key ?>]" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="<?= $fId ?>" name="f[<?= $key ?>]" value="1" <?= $value === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="<?= $fId ?>"><?= e($field['label']) ?></label>
        </div>
    <?php else: ?>
        <label class="form-label fw-semibold" for="<?= $fId ?>"><?= e($field['label']) ?><?= $fRequired ? ' <span class="text-danger">*</span>' : '' ?></label>

        <?php if ($fType === 'textarea'): ?>
            <textarea class="form-control<?= $fInvalid ?>" id="<?= $fId ?>" name="f[<?= $key ?>]" rows="<?= (int) ($field['rows'] ?? 4) ?>"><?= e($value) ?></textarea>

        <?php elseif ($fType === 'tags'): ?>
            <input type="text" class="form-control<?= $fInvalid ?>" id="<?= $fId ?>" name="f[<?= $key ?>]" value="<?= e(is_array($value) ? implode(', ', $value) : $value) ?>">

        <?php elseif ($fType === 'icon'): ?>
            <div class="input-group">
                <span class="input-group-text fs-5" aria-hidden="true"><i class="bi <?= e(icon_class((string) $value, 'bi-question-circle')) ?>" data-icon-preview="<?= $fId ?>"></i></span>
                <input type="text" class="form-control<?= $fInvalid ?>" id="<?= $fId ?>" name="f[<?= $key ?>]" value="<?= e($value) ?>"
                    placeholder="bi-stars" list="fh-icon-list" data-icon-input>
            </div>
            <div class="form-text">Any <a href="https://icons.getbootstrap.com/" target="_blank" rel="noopener">Bootstrap Icons</a> name, e.g. <code>bi-cloud</code>.</div>

        <?php elseif ($fType === 'image'): ?>
            <?php if ($value): ?>
                <div class="mb-2"><img src="<?= e(img_url($value)) ?>" alt="" class="fh-admin-thumb"></div>
            <?php endif; ?>
            <input type="file" class="form-control<?= $fInvalid ?>" id="<?= $fId ?>" name="img_<?= $key ?>" accept="image/png,image/jpeg,image/webp,image/gif">
            <div class="form-text"><?= $value ? 'Choose a file only to replace the current image. ' : '' ?>PNG, JPG, WebP or GIF, up to 5 MB. Converted to WebP automatically.</div>

        <?php elseif ($fType === 'secret'):
            // Saved secrets are never sent back to the browser; blank keeps the current value
            $fSource = function_exists('notify_setting_source') ? notify_setting_source($key) : '';
            $fHasSaved = (string) $value !== '';
            ?>
            <input type="password" class="form-control<?= $fInvalid ?>" id="<?= $fId ?>" name="f[<?= $key ?>]" value=""
                autocomplete="new-password" placeholder="<?= $fHasSaved ? '•••••••• saved, leave blank to keep' : ($fSource === 'secrets' ? 'Using the value in secrets.php' : 'Not set') ?>">
            <?php if ($fHasSaved): ?>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="<?= $fId ?>_clear" name="clear[<?= $key ?>]" value="1">
                    <label class="form-check-label small" for="<?= $fId ?>_clear">Remove the saved value</label>
                </div>
            <?php endif; ?>

        <?php elseif ($fType === 'select'): ?>
            <select class="form-select<?= $fInvalid ?>" id="<?= $fId ?>" name="f[<?= $key ?>]">
                <?php foreach ($field['options'] as $fOptValue => $fOptLabel): ?>
                    <option value="<?= e($fOptValue) ?>" <?= (string) $value === (string) $fOptValue ? 'selected' : '' ?>><?= e($fOptLabel) ?></option>
                <?php endforeach; ?>
            </select>

        <?php elseif ($fType === 'number'): ?>
            <input type="number" class="form-control<?= $fInvalid ?>" id="<?= $fId ?>" name="f[<?= $key ?>]" value="<?= e($value) ?>"
                min="<?= (int) ($field['min'] ?? 0) ?>" max="<?= (int) ($field['max'] ?? 999999) ?>" style="max-width:180px">

        <?php else: ?>
            <input type="<?= in_array($fType, ['url', 'email', 'tel', 'date'], true) ? $fType : 'text' ?>" class="form-control<?= $fInvalid ?>"
                id="<?= $fId ?>" name="f[<?= $key ?>]" value="<?= e($value) ?>"
                <?= $fType === 'emails' ? 'placeholder="team@yourdomain.com, sales@yourdomain.com"' : '' ?>>
            <?php
            // Show when a notification setting is still coming from secrets.php
            if ((string) $value === '' && function_exists('notify_setting_source') && notify_setting_source($key) === 'secrets'): ?>
                <div class="form-text text-info">Currently using the value from secrets.php: <?= e(notify_setting($key)) ?></div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($error): ?><div class="invalid-feedback d-block"><?= e($error) ?></div><?php endif; ?>
    <?php endif; ?>
    <?php if (!empty($field['help'])): ?><div class="form-text"><?= e($field['help']) ?></div><?php endif; ?>
</div>
