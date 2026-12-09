<?php
declare(strict_types=1);

[$filters, $where, $params] = admin_filters();
$total = (int) query('SELECT COUNT(*) FROM submissions' . $where, $params)->fetchColumn();
$last = max(1, (int) ceil($total / 25));
$page = min($last, max(1, (int) input($_GET, 'page')));
$offset = ($page - 1) * 25;
$rows = query(
    'SELECT id, reference, partner_type, entity_code, legal_name, trn, tin, status, created_at
     FROM submissions' . $where . ' ORDER BY created_at DESC, id DESC LIMIT 25 OFFSET ' . $offset,
    $params
)->fetchAll();
$counts = query('SELECT status, COUNT(*) AS total FROM submissions GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$activeFilters = array_filter($filters, static fn(string $value): bool => $value !== '');
$companies = entities();
$pagination = static fn(int $number): string => '/admin/?' . http_build_query(['page' => $number] + $activeFilters);
page_start('Submissions', true);
?>
<div class="page-intro">
    <div class="container shell admin-intro">
        <div><h1>Submissions</h1><p>Review customer and supplier e-invoicing information.</p></div>
        <a class="btn btn-primary" href="<?= e('/admin/?' . http_build_query(['view' => 'export'] + $activeFilters)) ?>"><?= icon('download') ?> Export to Excel</a>
    </div>
</div>
<div class="container shell admin-content">
    <section class="row g-3 mb-4" aria-label="Submission counts">
        <?php foreach ([
            ['Total received', array_sum($counts), 'folder2-open'],
            ['Pending', $counts['pending'] ?? 0, 'list-task'],
            ['Verified', $counts['verified'] ?? 0, 'patch-check'],
            ['Rejected', $counts['rejected'] ?? 0, 'exclamation-circle'],
        ] as [$caption, $number, $glyph]): ?>
        <div class="col-6 col-lg-3">
            <div class="panel stat"><span><?= icon($glyph) ?> <?= e($caption) ?></span><strong><?= e(number_format((int) $number)) ?></strong></div>
        </div>
        <?php endforeach; ?>
    </section>
    <section class="panel filter-panel">
        <form method="get" action="/admin/">
            <div class="filters">
                <div class="filter-search">
                    <label for="q" class="form-label">Search</label>
                    <input class="form-control" type="search" name="q" id="q" placeholder="Company name, TRN or TIN" maxlength="150" value="<?= e($filters['q']) ?>">
                </div>
                <?php admin_select('type', 'Partner type', ['customer' => 'Customer', 'supplier' => 'Supplier'], $filters['type']); ?>
                <?php admin_select('company', 'Al Namariq company', array_map(static fn(array $company): string => $company['branch'][0], $companies), $filters['company']); ?>
                <?php admin_select('status', 'Status', array_map(static fn(array $status): string => $status[0], statuses()), $filters['status']); ?>
                <?php foreach (['from' => 'From date', 'to' => 'To date'] as $key => $label): ?>
                <div>
                    <label for="<?= $key ?>" class="form-label"><?= e($label) ?></label>
                    <input class="form-control" type="date" id="<?= $key ?>" name="<?= $key ?>" value="<?= e($filters[$key]) ?>">
                </div>
                <?php endforeach; ?>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary"><?= icon('search') ?> Apply filters</button>
                <?php if ($activeFilters): ?><a href="/admin/" class="btn btn-light">Clear filters</a><?php endif; ?>
            </div>
        </form>
    </section>
    <section class="panel results-panel" aria-labelledby="results-title">
        <div class="results-heading"><h2 id="results-title">Results</h2><span><?= e(number_format($total)) ?> <?= $total === 1 ? 'submission' : 'submissions' ?></span></div>
        <?php if (!$rows): ?>
            <p class="empty-state">No submissions match these filters.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th scope="col">Partner</th><th scope="col">Type</th><th scope="col">Al Namariq company</th><th scope="col">TRN / TIN</th><th scope="col">Received (UAE)</th><th scope="col">Status</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                <tr>
                    <td><a class="partner-link" href="/admin/?view=detail&amp;id=<?= e($row['id']) ?>" dir="auto"><?= e($row['legal_name']) ?></a><small><?= e($row['reference']) ?></small></td>
                    <td><?= e(ucfirst($row['partner_type'])) ?></td>
                    <td><?= e($companies[$row['entity_code']]['name'][0]) ?><small><?= e($companies[$row['entity_code']]['branch'][0]) ?></small></td>
                    <td><span class="text-nowrap"><?= e($row['trn'] ?? '—') ?></span><small><?= e($row['tin'] ?? '—') ?></small></td>
                    <td class="text-nowrap"><?= e(substr($row['created_at'], 0, 10)) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        <?php if ($last > 1): ?>
        <nav class="results-pagination" aria-label="Results pages">
            <?php if ($page > 1): ?><a href="<?= e($pagination($page - 1)) ?>">Previous</a><?php endif; ?>
            <span>Page <?= $page ?> of <?= $last ?></span>
            <?php if ($page < $last): ?><a href="<?= e($pagination($page + 1)) ?>">Next</a><?php endif; ?>
        </nav>
        <?php endif; ?>
    </section>
</div>
<?php page_end(true);
