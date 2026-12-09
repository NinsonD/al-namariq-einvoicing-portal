<?php
declare(strict_types=1);

require (require __DIR__ . '/location.php') . '/bootstrap.php';
start_app();

$reference = input($_GET, 'ref');
if (!isset($_SESSION['receipts'][$reference])) {
    message_page(tr('Confirmation unavailable', 'التأكيد غير متاح'),
        tr('Confirmation is available in the browser session that submitted the form.', 'يتوفر التأكيد في جلسة المتصفح التي أُرسل منها النموذج.'), 404);
}
$title = tr('Submission received', 'تم استلام الطلب');
page_start($title, false, '/confirmation.php?ref=' . rawurlencode($reference));
?>
<div class="container shell confirmation-wrap">
    <section class="panel confirmation" aria-labelledby="confirmation-title">
        <div class="confirm-icon"><?= icon('check2') ?></div>
        <h1 id="confirmation-title"><?= e($title) ?></h1>
        <p><?= e(tr('The Accounts team will review your information and supporting documents.', 'سيراجع قسم الحسابات بياناتك والمستندات الداعمة.')) ?></p>
        <div class="reference-block">
            <span><?= e(tr('Your reference number', 'رقم الطلب المرجعي')) ?></span>
            <strong dir="ltr"><?= e($reference) ?></strong>
        </div>
        <p><?= e(tr('Keep this number for your records.', 'احتفظ بهذا الرقم للرجوع إليه.')) ?></p>
        <a class="btn btn-primary" href="/"><?= e(tr('Return to home', 'العودة إلى الصفحة الرئيسية')) ?></a>
    </section>
</div>
<?php page_end();
