<?php require_once APPROOT . '/views/admin/inc/head.php' ?>
<?php require_once APPROOT . '/views/admin/inc/_sidebar.php' ?>

<?php
$type = $data['type'];
$base = URLROOT . '/admin/' . $type;
$isEnquiries = $type === 'enquiries';
$hasFilters = $data['q'] !== '' || $data['category'] !== '' || $data['source'] !== '' || $data['filter'] !== 'all' || $data['stage'] !== '';
$stages = lead_stages();

// Build a list URL keeping the current filters, with some values changed
$url = function (array $changes = [], string $path = '') use ($base, $data) {
    $params = array_filter(array_merge([
        'q' => $data['q'],
        'status' => $data['filter'] === 'all' ? '' : $data['filter'],
        'stage' => $data['stage'],
        'category' => $data['category'],
        'source' => $data['source'],
        'page' => $data['page'] > 1 ? $data['page'] : '',
    ], $changes), fn($v) => $v !== '' && $v !== null);
    return ($path ?: $base) . ($params ? '?' . http_build_query($params) : '');
};
$exportUrl = $url(['page' => ''], URLROOT . '/admin/export/' . $type);
$from = $data['total'] ? ($data['page'] - 1) * 20 + 1 : 0;
$to = min($data['total'], $data['page'] * 20);
?>

<div class="content">
    <?php require_once APPROOT . '/views/admin/inc/_navbar.php' ?>

    <div class="container-fluid pt-4 px-4">
        <div class="bg-light rounded p-4">

            <!-- Pipeline stages -->
            <nav class="fh-stages" aria-label="Filter by stage">
                <a href="<?= $url(['stage' => '', 'page' => '']) ?>" class="<?= $data['stage'] === '' ? 'is-active' : '' ?>"
                    <?= $data['stage'] === '' ? 'aria-current="page"' : '' ?>>All <span><?= array_sum($data['stageCounts']) ?></span></a>
                <?php foreach ($stages as $key => $s): ?>
                    <a href="<?= $url(['stage' => $key, 'page' => '']) ?>" class="<?= $data['stage'] === $key ? 'is-active' : '' ?>"
                        <?= $data['stage'] === $key ? 'aria-current="page"' : '' ?>><?= $s['label'] ?> <span><?= (int) ($data['stageCounts'][$key] ?? 0) ?></span></a>
                <?php endforeach; ?>
            </nav>

            <!-- Filters -->
            <form method="GET" action="<?= $base ?>" class="fh-toolbar" role="search">
                <div class="fh-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="<?= e($data['q']) ?>" class="form-control"
                        placeholder="Search name, email, message…" aria-label="Search <?= strtolower($data['title']) ?>">
                </div>
                <select name="status" class="form-select" aria-label="Status" onchange="this.form.submit()">
                    <?php foreach (['' => 'All statuses', 'new' => 'New', 'handled' => 'Handled'] as $val => $label): ?>
                        <option value="<?= $val ?>" <?= ($data['filter'] === 'all' ? '' : $data['filter']) === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($isEnquiries && $data['categories']): ?>
                    <select name="category" class="form-select" aria-label="Category" onchange="this.form.submit()">
                        <option value="">All categories</option>
                        <?php foreach ($data['categories'] as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= $data['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <?php if ($data['sources']): ?>
                    <select name="source" class="form-select" aria-label="Source" onchange="this.form.submit()">
                        <option value="">All sources</option>
                        <?php foreach ($data['sources'] as $src): ?>
                            <option value="<?= e($src) ?>" <?= $data['source'] === $src ? 'selected' : '' ?>><?= e($src) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <?php if ($data['stage'] !== ''): ?><input type="hidden" name="stage" value="<?= e($data['stage']) ?>"><?php endif; ?>
                <button type="submit" class="btn btn-dark">Search</button>
                <?php if ($hasFilters): ?>
                    <a href="<?= $base ?>" class="btn btn-link text-muted px-1">Clear</a>
                <?php endif; ?>
                <span class="ms-auto small text-muted">
                    <?= $data['total'] ? "{$from}–{$to} of {$data['total']}" : '0 results' ?>
                </span>
                <a href="<?= e($exportUrl) ?>" class="btn btn-sm btn-outline-dark" title="Download this list as a spreadsheet (CSV)"><i class="bi bi-download me-1"></i>Export CSV</a>
            </form>

            <!-- Bulk actions (appears when rows are ticked) -->
            <form method="POST" action="<?= URLROOT ?>/admin/bulk" id="fh-bulk-form" data-bulk-form>
                <?php csrf_input(); ?>
                <input type="hidden" name="type" value="<?= $type ?>">
                <?php foreach (['q' => $data['q'], 'status' => $data['filter'] === 'all' ? '' : $data['filter'], 'stage' => $data['stage'], 'category' => $data['category'], 'source' => $data['source'], 'page' => $data['page']] as $k => $v): ?>
                    <input type="hidden" name="back[<?= $k ?>]" value="<?= e($v) ?>">
                <?php endforeach; ?>
                <div class="fh-bulk" data-bulk-bar hidden>
                    <strong data-bulk-count>0 selected</strong>
                    <button type="submit" name="op" value="handled" class="btn btn-sm btn-outline-light"><i class="bi bi-check-lg me-1"></i>Mark handled</button>
                    <button type="submit" name="op" value="reopen" class="btn btn-sm btn-outline-light"><i class="bi bi-arrow-counterclockwise me-1"></i>Mark new</button>
                    <div class="dropup">
                        <button type="button" class="btn btn-sm btn-outline-light dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-kanban me-1"></i>Move to</button>
                        <ul class="dropdown-menu">
                            <?php foreach ($stages as $key => $s): ?>
                                <li><button type="submit" name="op" value="stage:<?= $key ?>" class="dropdown-item"><?= $s['label'] ?></button></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <button type="submit" name="op" value="delete" class="btn btn-sm btn-outline-light btn-danger-soft"><i class="bi bi-trash me-1"></i>Delete</button>
                    <button type="button" class="btn btn-sm btn-link text-white-50 px-2" data-bulk-clear aria-label="Clear selection" title="Clear selection"><i class="bi bi-x-lg"></i></button>
                </div>
            </form>

            <?php if ($data['rows']): ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 fh-inbox">
                        <thead>
                            <tr>
                                <th class="fh-check"><input class="form-check-input" type="checkbox" data-select-all aria-label="Select all on this page"></th>
                                <th>Date</th>
                                <th>From</th>
                                <th><?= $isEnquiries ? 'Category' : 'Subject' ?></th>
                                <th>Stage</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $selectable = true; foreach ($data['rows'] as $row) include APPROOT . '/views/admin/inc/_inbox_row.php'; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($data['pages'] > 1): ?>
                    <nav class="mt-4" aria-label="Pages">
                        <ul class="pagination pagination-sm justify-content-center mb-0 fh-pagination">
                            <li class="page-item <?= $data['page'] <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= $url(['page' => $data['page'] - 1]) ?>" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a>
                            </li>
                            <?php for ($p = 1; $p <= $data['pages']; $p++):
                                // Show first, last and pages near the current one
                                if ($p !== 1 && $p !== $data['pages'] && abs($p - $data['page']) > 2) {
                                    if (abs($p - $data['page']) === 3) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                                    continue;
                                } ?>
                                <li class="page-item <?= $p === $data['page'] ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= $url(['page' => $p]) ?>" <?= $p === $data['page'] ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $data['page'] >= $data['pages'] ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= $url(['page' => $data['page'] + 1]) ?>" aria-label="Next page"><i class="bi bi-chevron-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="fh-empty">
                    <i class="bi <?= $hasFilters ? 'bi-search' : 'bi-inbox' ?>"></i>
                    <?= $hasFilters ? 'No ' . strtolower($data['title']) . ' match these filters.' : 'No ' . strtolower($data['title']) . ' yet.' ?>
                    <?php if ($hasFilters): ?><div class="mt-2"><a href="<?= $base ?>">Clear filters</a></div><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php require_once APPROOT . '/views/admin/inc/footer.php' ?>
