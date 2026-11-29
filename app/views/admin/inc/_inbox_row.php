<?php
// One inbox row. Expects $row (inquiry or contact record), $type ('enquiries' | 'messages')
// and optionally $selectable (adds a checkbox for bulk actions).
$isNew = (int) $row->status === 0;
$topic = $type === 'enquiries' ? ($row->category ?? '') : ($row->subject ?? '');
$link = URLROOT . '/admin/item/' . $type . '/' . (int) $row->id;
?>
<tr class="<?= $isNew ? 'fh-row-new' : '' ?>">
    <?php if (!empty($selectable)): ?>
        <td class="fh-check">
            <input class="form-check-input" type="checkbox" name="ids[]" value="<?= (int) $row->id ?>" form="fh-bulk-form"
                data-select-row aria-label="Select <?= e($row->name) ?>">
        </td>
    <?php endif; ?>
    <td class="text-nowrap"><?= e(date('j M Y', strtotime($row->date))) ?></td>
    <td>
        <a href="<?= $link ?>" class="text-decoration-none text-reset">
            <strong class="d-block"><?= e($row->name) ?></strong>
            <small class="text-muted"><?= e($row->email) ?></small>
            <?php if (!empty($row->source)): ?><small class="fh-src" title="Came from <?= e(lead_source_text($row)) ?>"><i class="bi bi-signpost" aria-hidden="true"></i> <?= e($row->source) ?></small><?php endif; ?>
        </a>
    </td>
    <td class="fh-col-topic"><?= e($topic) ?></td>
    <td>
        <?= stage_badge($row->stage ?? ($isNew ? 'new' : 'contacted')) ?>
    </td>
    <td class="text-end">
        <a href="<?= $link ?>" class="btn btn-sm btn-outline-dark">Open</a>
    </td>
</tr>
