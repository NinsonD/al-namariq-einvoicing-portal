<?php
declare(strict_types=1);

$row = query(
    'SELECT s.*, a.email AS reviewer_email FROM submissions s LEFT JOIN admins a ON a.id = s.reviewed_by WHERE s.id = ?',
    [$id]
)->fetch();
if (!$row) {
    message_page('Submission not found', 'Choose a submission from the Accounts dashboard.', 404, true);
}
$updated = $_SESSION['updated_submission'] ?? null;
unset($_SESSION['updated_submission']);
if (is_post()) {
    $status = input($_POST, 'status');
    if (!csrf_valid()) {
        message_page('Review session expired', 'Open the submission again before changing its status.', 403, true);
    }
    if (!isset(statuses()[$status])) {
        message_page('Invalid review status', 'Choose Pending, Verified or Rejected.', 422, true);
    }
    $version = input($_POST, 'review_version');
    if ($version !== (string) $row['review_version']) {
        $_SESSION['updated_submission'] = [$id, 'conflict'];
    } elseif ($status !== $row['status']) {
        $write = query(
            'UPDATE submissions SET status = ?, reviewed_at = NOW(), reviewed_by = ?,
             review_version = review_version + 1 WHERE id = ? AND review_version = ?',
            [$status, $account['id'], $id, $version]
        );
        $_SESSION['updated_submission'] = [$id, $write->rowCount() === 1 ? 'saved' : 'conflict'];
    }
    redirect('/admin/?view=detail&id=' . $id);
}
$documents = query('SELECT id, document_type, original_name, byte_size FROM documents WHERE submission_id = ? ORDER BY id', [$id])->fetchAll();
$company = entities()[$row['entity_code']];
$headings = ['business' => 'Business information', 'tax' => 'VAT and e-invoicing', 'address' => 'Registered address', 'contact' => 'Contact details'];
$fields = fields();
page_start('Submission ' . $row['reference'], true);
?>
<div class="page-intro">
    <div class="container shell">
        <a class="back-link" href="/admin/"><?= icon('arrow-left') ?> All submissions</a>
        <h1 dir="auto"><?= e($row['legal_name']) ?></h1>
        <p><bdi><?= e($row['reference']) ?></bdi> · <?= e(ucfirst($row['partner_type'])) ?> · <?= e($company['name'][0]) ?><br><?= e($company['branch'][0]) ?></p>
    </div>
</div>
<div class="container shell admin-content detail-layout">
    <div>
        <?php if ($updated && $updated[0] === $id): ?>
            <div class="alert <?= $updated[1] === 'saved' ? 'alert-success' : 'alert-warning' ?>" role="status">
                <?= $updated[1] === 'saved' ? 'Review status saved.' : 'The status changed while you were reviewing. Check the latest status and try again.' ?>
            </div>
        <?php endif; ?>
        <?php foreach (groups() as $group => $keys): ?>
            <section class="panel form-panel">
                <h2><?= e($headings[$group]) ?></h2>
                <dl class="field-grid record-fields">
                    <?php foreach ($keys as $key):
                        [$label, $kind, $options] = $fields[$key];
                        $value = $row[$key];
                        if ($kind === 'select') {
                            $value = $options[$value ?? ($key === 'mandatory_date' ? 'not_applicable' : '')][0] ?? $value;
                        }
                        ?>
                        <div><dt><?= e($label[0]) ?></dt><dd><bdi><?= e($value ?? '—') ?></bdi></dd></div>
                    <?php endforeach; ?>
                </dl>
            </section>
        <?php endforeach; ?>
        <section class="panel form-panel">
            <h2>Supporting documents</h2>
            <?php if (!$documents): ?><p>No supporting documents were submitted.</p><?php endif; ?>
            <ul class="documents-list">
                <?php foreach ($documents as $document): ?>
                <li>
                    <div>
                        <strong><?= e(document_labels()[$document['document_type']][0]) ?></strong>
                        <small><bdi><?= e($document['original_name']) ?></bdi> · <?= e(number_format($document['byte_size'] / 1024, 1)) ?> KB</small>
                    </div>
                    <a class="btn btn-light text-nowrap" href="/admin/?view=download&amp;id=<?= e($document['id']) ?>"><?= icon('download') ?> Download<span class="visually-hidden"> <?= e(document_labels()[$document['document_type']][0]) ?></span></a>
                </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
    <aside class="panel form-panel review-panel">
        <h2>Accounts review</h2>
        <p><?= status_badge($row['status']) ?></p>
        <dl class="record-fields">
            <dt>Received (UAE)</dt><dd><?= e($row['created_at']) ?></dd>
            <?php if ($row['reviewed_at']): ?>
            <dt>Last reviewed (UAE)</dt><dd><?= e($row['reviewed_at']) ?></dd>
            <?php if ($row['reviewer_email']): ?><dt>Reviewed by</dt><dd><?= e($row['reviewer_email']) ?></dd><?php endif; ?>
            <?php endif; ?>
        </dl>
        <form method="post" action="/admin/?view=detail&amp;id=<?= e($id) ?>">
            <?= csrf_input() ?>
            <input type="hidden" name="review_version" value="<?= e($row['review_version']) ?>">
            <label for="status" class="form-label">Review status</label>
            <select class="form-select mb-3" name="status" id="status">
                <?php foreach (statuses() as $value => [$label]): ?>
                    <option value="<?= e($value) ?>" <?= $value === $row['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary w-100" type="submit">Save status</button>
        </form>
    </aside>
</div>
<?php page_end(true);
