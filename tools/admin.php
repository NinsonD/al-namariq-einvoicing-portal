<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$email = strtolower(trim($argv[1] ?? ''));
if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php tools/admin.php accounts@example.test\n");
    exit(1);
}
$password = bin2hex(random_bytes(18));
$hash = password_hash($password, PASSWORD_DEFAULT);
fwrite(STDERR, "Account: $email\nTemporary password: $password\nStore the password in your password manager.\n");
printf(
    "INSERT INTO admins (email, password_hash) VALUES (UNHEX('%s'), '%s') "
    . "ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash);\n",
    bin2hex($email),
    $hash
);
