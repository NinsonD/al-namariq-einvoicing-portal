<?php
declare(strict_types=1);

$private = require __DIR__ . '/location.php';
require $private . '/bootstrap.php';
require $private . '/submission.php';

start_app();
$type = input($_GET, 'type');
if (!in_array($type, ['customer', 'supplier'], true)) {
    message_page(tr('Form not found', 'النموذج غير موجود'), tr('Choose a customer or supplier form from the homepage.', 'اختر نموذج العملاء أو الموردين من الصفحة الرئيسية.'), 404);
}
$companies = available_entities($type);
$path = '/form.php?type=' . $type;
$errors = [];
$values = ['contact_date' => date('Y-m-d'), 'country' => tr('United Arab Emirates', 'الإمارات العربية المتحدة')];
if ($type === 'supplier') {
    $values['entity_code'] = 'sharjah';
}
$key = bin2hex(random_bytes(24));

if (is_post()) {
    [$values, $errors] = validate_submission($type);
    $submittedKey = input($_POST, 'request_key');
    if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors = ['form' => tr('The request exceeded the upload limit or could not be read. Select files of 8 MB or less and try again.',
            'تجاوز الطلب حد الرفع أو تعذرت قراءته. اختر ملفات لا يزيد حجم كل منها عن 8 ميغابايت وحاول مجدداً.')];
        http_response_code(413);
    } elseif (input($_POST, 'lang') !== lang() || !csrf_valid() || !preg_match('/\A[a-f0-9]{48}\z/', $submittedKey)) {
        $errors['form'] = tr('This form session expired. Review the information and submit again.', 'انتهت جلسة هذا النموذج. راجع البيانات وأرسل الطلب مرة أخرى.');
        http_response_code(403);
    } elseif (!rate_allowed('submission-ip', 24, 900)) {
        $errors['form'] = tr('Too many attempts. Please try again shortly.', 'عدد المحاولات كبير. يرجى المحاولة بعد قليل.');
    } else {
        $key = $submittedKey;
        $reference = query('SELECT reference FROM submissions WHERE request_key = ?', [$key])->fetchColumn();
        if ($reference === false) {
            [$documents, $uploadErrors] = validate_uploads($values);
            $errors += $uploadErrors;
            if ($errors === []) {
                $reference = save_submission($type, $key, $values, $documents);
            }
        }
        if ($reference !== false) {
            $_SESSION['receipts'][$reference] = $type;
            $_SESSION['receipts'] = array_slice($_SESSION['receipts'], -10, null, true);
            redirect('/confirmation.php?ref=' . rawurlencode($reference));
        }
        http_response_code(422);
    }
    if ($type === 'supplier') {
        $values['entity_code'] = 'sharjah';
    }
}

$choices = partner_form_choices();
$choice = $choices[$type];
$otherType = $type === 'customer' ? 'supplier' : 'customer';
$heading = $choice['title'];
$sections = [
    'business' => ['building', ['Business information', 'بيانات المنشأة']],
    'tax' => ['file-earmark-text', ['VAT and e-invoicing', 'ضريبة القيمة المضافة والفوترة الإلكترونية']],
    'address' => ['geo-alt', ['Registered address', 'العنوان المسجل']],
    'contact' => ['people', ['Contact details', 'بيانات التواصل']],
    'documents' => ['cloud-arrow-up', ['Supporting documents', 'المستندات الداعمة']],
];
$hints = [
    'peppol_id' => tr('For UAE participants the scheme is usually 0235 followed by the TIN, where applicable (0235:TIN).',
        'للمشاركين في الإمارات، يُستخدم عادة رمز المخطط 0235 متبوعاً برقم التعريف الضريبي عند الاقتضاء (0235:TIN).'),
    'beneficiary_trn' => tr('Provide this only if applicable.', 'أدخل هذا الرقم عند الاقتضاء.'),
    'emirate' => tr('Required for UAE addresses.', 'مطلوبة للعناوين داخل الإمارات.'),
];
$definitions = fields();
page_start($heading, false, $path);
portal_announcement();
?>
<div class="page-intro partner-intro partner-<?= $type ?>">
    <div class="container shell">
        <div class="partner-intro-nav">
            <a class="back-link" href="/#choose"><?= icon(tr('arrow-left', 'arrow-right')) ?> <?= e(tr('All forms', 'جميع النماذج')) ?></a>
            <a class="partner-switch" href="/form.php?type=<?= $otherType ?>"><?= e($choices[$otherType]['open']) ?> <?= icon(tr('arrow-right', 'arrow-left')) ?></a>
        </div>
        <div class="choice-heading">
            <span class="icon-tile"><?= icon($choice['icon']) ?></span>
            <h1><?= e($heading) ?></h1>
        </div>
        <p><?= e($choice['description']) ?></p>
    </div>
</div>
<div class="container shell form-layout">
    <aside class="form-sidebar">
        <nav class="panel section-nav" aria-label="<?= e(tr('Form sections', 'أقسام النموذج')) ?>">
            <p class="sidebar-title"><?= e(tr('Form sections', 'أقسام النموذج')) ?></p>
            <?php foreach ($sections as $id => [$glyph, $caption]): ?>
                <a href="#<?= $id ?>"><?= icon($glyph) ?> <?= e(l($caption)) ?></a>
            <?php endforeach; ?>
        </nav>
        <details class="branch-details">
            <summary><?= icon('building') ?> <?= e(tr('Al Namariq e-invoicing details', 'بيانات الفوترة الإلكترونية للنماريق')) ?></summary>
            <div class="branch-companies">
                <?php foreach ($companies as $code => $company) {
                    company_details($code, $company);
                } ?>
            </div>
        </details>
    </aside>
    <form method="post" action="<?= e($path) ?>" enctype="multipart/form-data" class="partner-form partner-<?= $type ?>" data-partner-form>
        <?= csrf_input() ?>
        <input type="hidden" name="request_key" value="<?= e($key) ?>">
        <input type="hidden" name="lang" value="<?= e(lang()) ?>">
        <?php error_summary($errors); ?>
        <p class="form-instructions"><?= e(tr('Enter the details shown on your official registration documents.', 'أدخل البيانات كما تظهر في مستندات التسجيل الرسمية.')) ?></p>
        <p class="required-note"><span class="required">*</span> <?= e(tr('Required fields', 'حقول إلزامية')) ?></p>
        <?php foreach (groups() as $group => $keys): ?>
        <section id="<?= $group ?>" class="panel form-panel" aria-labelledby="<?= $group ?>-title">
            <h2 id="<?= $group ?>-title"><?= icon($sections[$group][0]) ?> <?= e(l($sections[$group][1])) ?></h2>
            <div class="field-grid">
                <?php if ($group === 'business'): ?>
                    <?php if ($type === 'supplier'): ?>
                    <div class="field field-wide">
                        <span class="form-label d-block"><?= e(tr('Al Namariq company', 'شركة النماريق')) ?></span>
                        <div class="selected-entity" id="entity_code" tabindex="-1"><bdi><?= e($companies['sharjah']['name'][0]) ?></bdi>
                            <small><?= e(tr('Sharjah · Main branch', 'الشارقة · الفرع الرئيسي')) ?></small>
                        </div>
                        <input type="hidden" name="entity_code" value="sharjah">
                    </div>
                    <?php else:
                        $options = array_map(static fn(array $company): array => $company['branch'], $companies);
                        field_control('entity_code', [['Al Namariq company', 'شركة النماريق'], 'select', $options, true], $values, $errors);
                    endif; ?>
                <?php endif; ?>
                <?php foreach ($keys as $id): ?>
                    <?php field_control($id, $definitions[$id], $values, $errors, condition_for($id), $hints[$id] ?? ''); ?>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endforeach; ?>
        <section id="documents" class="panel form-panel" aria-labelledby="documents-title">
            <h2 id="documents-title"><?= icon('cloud-arrow-up') ?> <?= e(l($sections['documents'][1])) ?></h2>
            <p class="section-copy"><?= e(tr('All supporting documents are optional. If you attach any, use PDF, JPG or PNG files up to 8 MB each.',
                'جميع المستندات الداعمة اختيارية. إذا أرفقت أي مستند، فاستخدم ملفات PDF أو JPG أو PNG بحجم لا يتجاوز 8 ميغابايت لكل ملف.')) ?></p>
            <?php if ($errors !== []): ?>
                <p class="section-copy"><?= e(tr('If you selected files, select them again before resubmitting.',
                    'إذا اخترت ملفات، فأعد اختيارها قبل إعادة الإرسال.')) ?></p>
            <?php endif; ?>
            <noscript><p class="section-copy"><?= e(tr('Enter the TRN if VAT registered. Enter the TIN if registered for e-invoicing.',
                'أدخل رقم التسجيل الضريبي إذا كنت مسجلاً في ضريبة القيمة المضافة. أدخل رقم التعريف الضريبي إذا كنت مسجلاً في الفوترة الإلكترونية.')) ?></p></noscript>
            <div class="field-grid">
                <?php foreach (document_labels() as $id => $label) {
                    field_control($id, [$label, 'file', 0, false], [], $errors, condition_for($id));
                } ?>
            </div>
        </section>
        <div class="submit-panel">
            <p><?= icon('shield-check') ?> <?= e(tr('Your submission goes to the Al Namariq Accounts team for review.', 'يُرسل طلبك إلى قسم الحسابات لدى النماريق للمراجعة.')) ?></p>
            <button class="btn partner-submit" type="submit"><?= e($choice['submit']) ?> <?= icon(tr('arrow-right', 'arrow-left')) ?></button>
        </div>
    </form>
</div>
<?php page_end();
