<?php
declare(strict_types=1);

$private = require dirname(__DIR__) . '/location.php';
require $private . '/bootstrap.php';
require $private . '/accounts.php';
start_app(true);

$view = input($_GET, 'view') ?: 'list';
$account = current_admin();
if ($view === 'logout') {
    if (!is_post() || !csrf_valid()) {
        message_page('Sign-out unavailable', 'Open the Accounts workspace and use the sign-out button.', 403, true);
    }
    clear_admin();
}

if ($account === null) {
    if ($view !== 'list' && $view !== 'login') {
        redirect('/admin/?view=login');
    }
    $error = is_post() ? authenticate() : null;
    page_start('Accounts sign-in', true);
    ?>
    <div class="container shell confirmation-wrap">
        <section class="panel login-panel">
            <div class="icon-tile"><?= icon('lock') ?></div>
            <h1>Accounts sign-in</h1>
            <p>Sign in to review and verify e-invoicing submissions.</p>
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="/admin/?view=login">
                <?= csrf_input() ?>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" id="email" autocomplete="username" maxlength="254" required value="<?= e(input($_POST, 'email')) ?>">
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" name="password" id="password" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Sign in <?= icon('arrow-right') ?></button>
            </form>
        </section>
    </div>
    <?php
    page_end(true);
    exit;
}

if ($view === 'login') {
    redirect('/admin/');
}
if ($view === 'export') {
    require $private . '/export.php';
    export_workbook();
}
$id = input($_GET, 'id');
if ($view === 'download' || $view === 'detail') {
    if (!preg_match('/\A[1-9][0-9]{0,17}\z/', $id)) {
        message_page('Item not found', 'Choose a submission from the Accounts dashboard.', 404, true);
    }
}
if ($view === 'download') {
    download_document($id);
}
if ($view === 'detail') {
    require $private . '/admin-detail.php';
    exit;
}
if ($view !== 'list') {
    message_page('Page not found', 'Return to the Accounts dashboard.', 404, true);
}
require $private . '/admin-list.php';
