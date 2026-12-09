<?php
declare(strict_types=1);

require (require __DIR__ . '/location.php') . '/bootstrap.php';
start_app();

page_start(tr('E-invoicing information collection', 'جمع بيانات الفوترة الإلكترونية'));
portal_announcement();
?>
<section class="hero">
    <div class="container shell hero-inner">
        <div class="hero-copy">
            <p class="hero-kicker"><span></span><?= e(tr('UAE E-INVOICING', 'الفوترة الإلكترونية في الإمارات')) ?></p>
            <h1><?= e(tr('E-invoicing information collection', 'جمع بيانات الفوترة الإلكترونية')) ?></h1>
            <p><?= e(tr('Submit your company details and supporting documents so Al Namariq Group can update your billing records.',
                'أرسل بيانات شركتك والمستندات الداعمة لتتمكن مجموعة النماريق من تحديث سجلات الفوترة الخاصة بك.')) ?></p>
            <a class="btn hero-button" href="#choose"><?= e(tr('Choose your form', 'اختر نموذجك')) ?> <?= icon(tr('arrow-right', 'arrow-left')) ?></a>
        </div>
        <div class="hero-art" aria-hidden="true">
            <div class="art-orbit"></div>
            <div class="doc-shadow"></div>
            <div class="doc">
                <div class="doc-icon"><?= icon('file-earmark-text') ?></div>
                <div class="doc-line doc-long"></div><div class="doc-line doc-short"></div>
                <div class="doc-table"><i></i><i></i><i></i></div>
            </div>
            <div class="art-check"><?= icon('check2') ?></div>
        </div>
    </div>
</section>
<div class="container shell landing-content">
    <section id="choose" class="choice-section" aria-labelledby="choose-title">
        <h2 id="choose-title"><?= e(tr('Choose your form', 'اختر نموذجك')) ?></h2>
        <div class="row g-3 g-lg-4">
            <?php foreach ([
                'customer' => ['people', ['Customer form', 'نموذج العملاء'], ['For customers who purchase from Al Namariq Group.', 'للعملاء الذين يشترون من مجموعة النماريق.']],
                'supplier' => ['truck', ['Supplier form', 'نموذج الموردين'], ['For suppliers who provide goods or services to Al Namariq Group.', 'للموردين الذين يقدمون السلع أو الخدمات لمجموعة النماريق.']],
            ] as $type => [$glyph, $heading, $description]): ?>
            <div class="col-md-6">
                <a class="choice-card" href="/form.php?type=<?= $type ?>">
                    <span class="icon-tile"><?= icon($glyph) ?></span>
                    <span class="choice-text"><strong><?= e(l($heading)) ?></strong><span><?= e(l($description)) ?></span></span>
                    <span class="choice-arrow"><?= icon(tr('arrow-right', 'arrow-left')) ?></span>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="companies-section" aria-labelledby="companies-title">
        <h2 id="companies-title"><?= e(tr('Al Namariq e-invoicing details', 'بيانات الفوترة الإلكترونية للنماريق')) ?></h2>
        <div class="row g-3 g-lg-4">
            <?php foreach (entities() as $code => $company): ?>
            <div class="col-lg-6 d-flex"><?php company_details($code, $company); ?></div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<?php page_end();
