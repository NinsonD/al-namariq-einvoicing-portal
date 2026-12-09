<?php
declare(strict_types=1);

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function lang(): string
{
    return $GLOBALS['lang'] ?? 'en';
}

function tr(string $en, string $ar): string
{
    return lang() === 'ar' ? $ar : $en;
}

function l(array $pair): string
{
    return tr($pair[0], $pair[1]);
}

function icon(string $name): string
{
    return '<span class="bi bi-' . e($name) . '" aria-hidden="true"></span>';
}

function partner_form_choices(): array
{
    return [
        'customer' => [
            'icon' => 'people',
            'title' => tr('Customer form', 'نموذج العميل'),
            'description' => tr('Use this form if your company buys from Al Namariq Group.',
                'استخدم هذا النموذج إذا كانت شركتك تشتري من مجموعة النماريق.'),
            'open' => tr('Open customer form', 'فتح نموذج العميل'),
            'submit' => tr('Submit customer information', 'إرسال بيانات العميل'),
        ],
        'supplier' => [
            'icon' => 'truck',
            'title' => tr('Supplier form', 'نموذج المورد'),
            'description' => tr('Use this form if your company sells goods or provides services to Al Namariq Group.',
                'استخدم هذا النموذج إذا كانت شركتك تبيع بضائع أو تقدم خدمات لمجموعة النماريق.'),
            'open' => tr('Open supplier form', 'فتح نموذج المورد'),
            'submit' => tr('Submit supplier information', 'إرسال بيانات المورد'),
        ],
    ];
}

function account_link(): string
{
    return '<a class="footer-link" href="/admin/">' . icon('lock') . ' ' . e(tr('Accounts sign-in', 'دخول قسم الحسابات')) . '</a>';
}

function portal_announcement(): void
{
    $message = tr(
        'All customers and suppliers must complete or update this form by 31 December 2026. Al Namariq Group will start e-invoicing on 1 January 2027.',
        'على جميع العملاء والموردين تعبئة هذا النموذج أو تحديث بياناته بحلول 31 ديسمبر 2026. ستبدأ مجموعة النماريق تطبيق الفوترة الإلكترونية في 1 يناير 2027.'
    );
    ?>
<section class="portal-news" aria-labelledby="portal-news-label" data-portal-news>
    <div class="container shell portal-news-inner">
        <span class="portal-news-label" id="portal-news-label"><?= e(tr('Notice', 'تنبيه')) ?></span>
        <div class="portal-news-viewport" id="portal-news-message">
            <div class="portal-news-track">
                <p class="portal-news-message"><?= e($message) ?></p>
                <p class="portal-news-message portal-news-copy" aria-hidden="true"><?= e($message) ?></p>
            </div>
        </div>
        <button type="button" class="portal-news-toggle" aria-controls="portal-news-message" hidden>
            <span data-news-pause><?= e(tr('Pause', 'إيقاف مؤقت')) ?></span>
            <span data-news-play hidden><?= e(tr('Resume', 'استئناف')) ?></span>
        </button>
    </div>
</section>
    <?php
}

function page_start(string $title, bool $admin = false, string $page = '/'): void
{
    $dir = lang() === 'ar' ? 'rtl' : 'ltr';
    $bootstrap = $dir === 'rtl' ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css';
    $next = $dir === 'rtl' ? 'en' : 'ar';
    $url = $page . (str_contains($page, '?') ? '&' : '?') . 'lang=' . $next;
    ?>
<!doctype html>
<html lang="<?= e(lang()) ?>" dir="<?= $dir ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e(tr('Al Namariq Group', 'مجموعة النماريق')) ?></title>
    <link rel="icon" type="image/png" href="/assets/al-namariq.png">
    <link rel="stylesheet" href="/assets/<?= $bootstrap ?>">
    <link rel="stylesheet" href="/assets/site.css?v=2">
    <script src="/assets/site.js" defer></script>
</head>
<body>
<a class="visually-hidden-focusable skip-link" href="#main"><?= e(tr('Skip to content', 'الانتقال إلى المحتوى')) ?></a>
<header class="site-header">
    <div class="container shell header-inner">
        <a class="brand" href="/" aria-label="<?= e(tr('Al Namariq Group home', 'الصفحة الرئيسية لمجموعة النماريق')) ?>">
            <img src="/assets/al-namariq.png" alt="<?= e(tr('Al Namariq Group', 'مجموعة النماريق')) ?>" width="116" height="68">
        </a>
        <span class="header-caption"><?= e($admin ? 'Accounts workspace' : tr('E-invoicing portal', 'بوابة الفوترة الإلكترونية')) ?></span>
        <div class="header-action">
            <?php if (!$admin): ?>
                <a class="language" href="<?= e($url) ?>" lang="<?= $next ?>">
                    <?= icon('globe2') ?> <?= $next === 'ar' ? 'العربية' : 'English' ?>
                </a>
            <?php elseif (isset($_SESSION['admin']['id'])): ?>
                <form method="post" action="/admin/?view=logout">
                    <?= csrf_input() ?>
                    <button type="submit" class="language"><?= icon('box-arrow-right') ?> Sign out</button>
                </form>
            <?php else: ?>
                <a class="language" href="/"><?= icon('house-door') ?> Public portal</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main id="main" tabindex="-1">
    <?php
}

function page_end(bool $admin = false): void
{
    ?>
</main>
<footer class="site-footer">
    <div class="container shell footer-inner">
        <span>© <?= date('Y') ?> <?= e(tr('Al Namariq Group', 'مجموعة النماريق')) ?></span>
        <?= $admin ? '<a class="footer-link" href="/">Public portal</a>' : account_link() ?>
    </div>
</footer>
</body>
</html>
    <?php
}

function company_details(string $code, array $company): void
{
    $legal = $company['name'][0];
    $information = [
        'license' => tr('Trade licence no.', 'رقم الرخصة التجارية'),
        'authority' => tr('Issuing authority', 'جهة الإصدار'),
        'trn' => tr('VAT TRN', 'رقم التسجيل الضريبي'),
        'tin' => tr('E-invoicing TIN', 'رقم التعريف للفوترة الإلكترونية'),
        'peppol' => $code === 'sharjah' ? tr('Peppol participant ID', 'معرّف مشارك Peppol') : tr('Electronic address / Peppol ID', 'العنوان الإلكتروني / معرّف Peppol'),
        'po_box' => tr('P.O. Box', 'صندوق البريد'),
    ];
    ?>
<article class="company-panel" data-company="<?= e($code) ?>">
    <p class="company-location"><?= icon('geo-alt') ?> <?= e(l($company['branch'])) ?></p>
    <h3 dir="auto"><?= e($legal) ?></h3>
    <p class="company-address"><strong><?= e(tr('Registered address', 'العنوان المسجل')) ?></strong> · <?= e(l($company['address'])) ?></p>
    <dl class="company-data">
        <?php foreach ($information as $key => $label): ?>
            <?php if (isset($company[$key])): ?>
                <div><dt><?= e($label) ?></dt><dd><bdi><?= e(is_array($company[$key]) ? l($company[$key]) : $company[$key]) ?></bdi></dd></div>
            <?php endif; ?>
        <?php endforeach; ?>
        <div><dt><?= e(tr('Mandatory implementation', 'التطبيق الإلزامي')) ?></dt><dd><?= e(tr('1 January 2027', '1 يناير 2027')) ?></dd></div>
    </dl>
</article>
    <?php
}

function error_summary(array $errors): void
{
    if ($errors === []) {
        return;
    }
    ?>
<section class="alert alert-danger error-summary" role="alert" tabindex="-1" data-error-summary>
    <strong><?= e(tr('Please review your submission.', 'يرجى مراجعة طلبك.')) ?></strong>
    <ul class="mb-0 mt-1">
    <?php foreach ($errors as $key => $message): ?>
        <?php if ($key === 'form'): ?>
            <li><?= e($message) ?></li>
        <?php else:
            $label = fields()[$key][0] ?? document_labels()[$key] ?? ['Al Namariq company', 'شركة النماريق'];
            ?>
            <li><a href="#<?= e($key) ?>"><?= e(l($label)) ?></a> — <?= e($message) ?></li>
        <?php endif; ?>
    <?php endforeach; ?>
    </ul>
</section>
    <?php
}

function field_control(string $key, array $field, array $values, array $errors, ?array $condition = null, string $hint = ''): void
{
    [$label, $kind, $constraint, $required] = $field;
    $value = $values[$key] ?? '';
    $error = $errors[$key] ?? '';
    $describe = trim(($hint !== '' ? $key . '-hint ' : '') . ($error !== '' ? $key . '-error' : ''));
    $id = e($key);
    $attrs = ' id="' . $id . '" name="' . $id . '"';
    $attrs .= $describe !== '' ? ' aria-describedby="' . e($describe) . '"' : '';
    $attrs .= $error !== '' ? ' aria-invalid="true"' : '';
    $attrs .= $required ? ($condition ? ' data-condition-required' : ' required') : '';
    $class = ($kind === 'select' ? 'form-select' : 'form-control') . ($error !== '' ? ' is-invalid' : '');
    $number = in_array($key, ['trn', 'beneficiary_trn'], true);
    $direction = $number || in_array($key, ['contact_phone', 'contact_email', 'tin', 'peppol_id'], true) ? 'ltr' : 'auto';
    ?>
<div class="field<?= in_array($key, ['entity_code', 'legal_name', 'address_line', 'peppol_id'], true) ? ' field-wide' : '' ?>"
    <?= $condition ? ' data-condition-field="' . e($condition[0]) . '" data-condition-value="' . e($condition[1]) . '"' : '' ?>>
    <label class="form-label" for="<?= $id ?>"><?= e(l($label)) ?>
        <?php if ($required): ?><span class="required" aria-hidden="true">*</span><?php endif; ?>
        <?php if (!$required): ?><span class="optional"><?= e(tr('Optional', 'اختياري')) ?></span><?php endif; ?>
    </label>
    <?php if ($kind === 'select'): ?>
        <select class="<?= $class ?>"<?= $attrs ?>>
            <option value=""><?= e(tr('Select an option', 'اختر خياراً')) ?></option>
            <?php foreach ($constraint as $option => $caption): ?>
                <option value="<?= e($option) ?>" <?= $value === $option ? 'selected' : '' ?>><?= e(l($caption)) ?></option>
            <?php endforeach; ?>
        </select>
    <?php elseif ($kind === 'file'): ?>
        <input class="<?= $class ?>" type="file"<?= $attrs ?> accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
    <?php else: ?>
        <input class="<?= $class ?>" type="<?= e($kind) ?>"<?= $attrs ?> dir="<?= $direction ?>"
            value="<?= e($value) ?>" <?= $kind === 'date' ? '' : 'maxlength="' . (int) $constraint . '"' ?>
            <?= $number ? 'inputmode="numeric"' : '' ?>>
    <?php endif; ?>
    <?php if ($hint !== ''): ?><div class="form-text" id="<?= $id ?>-hint"><?= e($hint) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="invalid-feedback" id="<?= $id ?>-error"><?= e($error) ?></div><?php endif; ?>
</div>
    <?php
}
