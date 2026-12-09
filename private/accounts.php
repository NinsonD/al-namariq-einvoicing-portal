<?php
declare(strict_types=1);

function current_admin(): ?array
{
    $session = $_SESSION['admin'] ?? null;
    if (!$session || $session['seen'] < time() - 1800 || $session['started'] < time() - 28800) {
        unset($_SESSION['admin']);
        return null;
    }
    $account = query('SELECT id, email, password_hash FROM admins WHERE id = ?', [$session['id']])->fetch();
    if (!$account || !hash_equals($session['credential'], hash('sha256', $account['password_hash']))) {
        unset($_SESSION['admin']);
        return null;
    }
    $_SESSION['admin']['seen'] = time();
    return $account;
}

function authenticate(): ?string
{
    if (!csrf_valid()) {
        http_response_code(403);
        return 'This sign-in session expired. Please try again.';
    }
    $email = strtolower(input($_POST, 'email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!rate_allowed('login-ip', 12, 900)
        || !rate_allowed('login-account', 35, 900, substr($email, 0, 254))) {
        return 'Too many sign-in attempts. Please try again shortly.';
    }
    $account = strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL)
        ? query('SELECT id, password_hash FROM admins WHERE email = ?', [$email])->fetch() : false;
    $dummy = '$2y$10$w0uUM4duUV8q38u1IX1vgugqB9t1980xwKQhmK8L1G9SSk2YI13S6';
    if (strlen($password) > 4096 || !password_verify($password, $account['password_hash'] ?? $dummy) || !$account) {
        http_response_code(401);
        return 'The email or password is incorrect.';
    }
    session_regenerate_id(true);
    $_SESSION = ['admin' => [
        'id' => $account['id'], 'seen' => time(), 'started' => time(),
        'credential' => hash('sha256', $account['password_hash']),
    ]];
    redirect('/admin/');
    return null;
}

function clear_admin(): void
{
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => 1, 'path' => $params['path'], 'secure' => $params['secure'],
        'httponly' => true, 'samesite' => 'Strict',
    ]);
    session_destroy();
    redirect('/admin/');
}

function admin_filters(): array
{
    $filters = array_map(static fn(string $key): string => input($_GET, $key), [
        'type' => 'type', 'company' => 'company', 'status' => 'status', 'from' => 'from', 'to' => 'to', 'q' => 'q',
    ]);
    $filters['type'] = in_array($filters['type'], ['customer', 'supplier'], true) ? $filters['type'] : '';
    $filters['company'] = isset(entities()[$filters['company']]) ? $filters['company'] : '';
    $filters['status'] = isset(statuses()[$filters['status']]) ? $filters['status'] : '';
    $filters['from'] = valid_date($filters['from']) ? $filters['from'] : '';
    $filters['to'] = valid_date($filters['to']) ? $filters['to'] : '';
    $filters['q'] = mb_check_encoding($filters['q'], 'UTF-8') ? mb_substr($filters['q'], 0, 150) : '';

    $conditions = [];
    $params = [];
    foreach (['type' => 'partner_type', 'company' => 'entity_code', 'status' => 'status'] as $key => $column) {
        if ($filters[$key] !== '') {
            $conditions[] = "$column = ?";
            $params[] = $filters[$key];
        }
    }
    if ($filters['from'] !== '') {
        $conditions[] = 'created_at >= ?';
        $params[] = $filters['from'] . ' 00:00:00';
    }
    if ($filters['to'] !== '') {
        $conditions[] = 'created_at <= ?';
        $params[] = $filters['to'] . ' 23:59:59';
    }
    if ($filters['q'] !== '') {
        $term = '%' . strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $numberTerm = digits($term);
        $conditions[] = "(legal_name LIKE ? ESCAPE '!' OR trn LIKE ? ESCAPE '!' OR tin LIKE ? ESCAPE '!')";
        array_push($params, $term, $numberTerm, $numberTerm);
    }
    return [$filters, $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '', $params];
}

function status_badge(string $status): string
{
    return '<span class="status status-' . e($status) . '">' . e(statuses()[$status][0] ?? $status) . '</span>';
}

function admin_select(string $key, string $label, array $options, string $selected): void
{
    ?>
    <div>
        <label for="<?= e($key) ?>" class="form-label"><?= e($label) ?></label>
        <select class="form-select" name="<?= e($key) ?>" id="<?= e($key) ?>">
            <option value="">All</option>
            <?php foreach ($options as $value => $text): ?>
                <option value="<?= e($value) ?>" <?= $selected === $value ? 'selected' : '' ?>><?= e($text) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php
}

function download_document(string $id): void
{
    $doc = query('SELECT * FROM documents WHERE id = ?', [$id])->fetch();
    if (!$doc || !preg_match('/\A[a-f0-9]{48}\z/', $doc['stored_name'])) {
        message_page('Document unavailable', 'This document could not be found.', 404, true);
    }
    $directory = private_directory();
    $path = realpath($directory . DIRECTORY_SEPARATOR . $doc['stored_name']);
    $extensions = ['application/pdf' => 'pdf', 'image/png' => 'png', 'image/jpeg' => 'jpg'];
    $extension = $extensions[$doc['mime_type']] ?? null;
    if (!$path || !within($path, $directory) || !is_file($path) || !$extension) {
        message_page('Document unavailable', 'This document could not be found.', 404, true);
    }
    $stream = fopen($path, 'rb');
    if ($stream === false) {
        message_page('Document unavailable', 'This document could not be read.', 404, true);
    }
    session_write_close();
    $fallback = $doc['document_type'] . '.' . $extension;
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($doc['original_name']));
    header('Content-Length: ' . filesize($path));
    fpassthru($stream);
    fclose($stream);
    exit;
}
