<?php
declare(strict_types=1);

function condition_for(string $field): ?array
{
    return match ($field) {
        'trn', 'vat_doc' => ['vat_registered', 'yes'],
        'tin', 'peppol_id', 'fta_doc' => ['einvoice_status', 'registered'],
        default => null,
    };
}

function validate_submission(string $type): array
{
    $values = [];
    $errors = [];
    $required = tr('Enter or select a value.', 'يرجى إدخال قيمة أو تحديد خيار.');
    $invalid = tr('Check the format and try again.', 'يرجى التحقق من الصيغة والمحاولة مرة أخرى.');
    $entity = input($_POST, 'entity_code');
    if (!isset(available_entities($type)[$entity])) {
        $errors['entity_code'] = tr('Select the Al Namariq company for this submission.', 'يرجى اختيار شركة النماريق لهذا الطلب.');
    }
    $values['entity_code'] = $entity;

    foreach (fields() as $key => [$label, $typeOfField, $constraint, $isRequired]) {
        $condition = condition_for($key);
        if ($condition && ($values[$condition[0]] ?? null) !== $condition[1]) {
            $values[$key] = null;
            continue;
        }
        $value = input($_POST, $key);
        if (in_array($key, ['trn', 'tin', 'peppol_id', 'beneficiary_trn', 'contact_phone'], true)) {
            $value = digits($value);
        }
        $values[$key] = $value === '' ? null : $value;
        if ($value === '') {
            if ($isRequired) {
                $errors[$key] = $required;
            }
            continue;
        }
        if (!mb_check_encoding($value, 'UTF-8') || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            $errors[$key] = $invalid;
            continue;
        }
        if ($typeOfField === 'select' ? !isset($constraint[$value]) : mb_strlen($value) > $constraint) {
            $errors[$key] = $invalid;
        } elseif ($typeOfField === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $errors[$key] = tr('Enter a valid email address.', 'يرجى إدخال عنوان بريد إلكتروني صالح.');
        } elseif ($typeOfField === 'date' && !valid_date($value)) {
            $errors[$key] = tr('Enter a valid date.', 'يرجى إدخال تاريخ صالح.');
        } elseif (in_array($key, ['trn', 'beneficiary_trn'], true) && !preg_match('/\A[0-9]{15}\z/', $value)) {
            $errors[$key] = tr('Enter a 15-digit TRN.', 'يرجى إدخال رقم تسجيل ضريبي مكون من 15 رقماً.');
        } elseif ($key === 'contact_phone' && (!preg_match('/\A[+0-9(). -]+\z/', $value)
                || strlen(preg_replace('/\D/', '', $value)) < 7)) {
            $errors[$key] = tr('Enter a valid contact number.', 'يرجى إدخال رقم تواصل صالح.');
        }
    }
    if ($values['mandatory_date'] === 'not_applicable') {
        $values['mandatory_date'] = null;
    }
    if ($values['emirate'] === null && in_array(mb_strtolower($values['country'] ?? ''), [
        'uae', 'u.a.e.', 'united arab emirates', 'الإمارات', 'الإمارات العربية المتحدة', 'الامارات العربية المتحدة',
    ], true)) {
        $errors['emirate'] = tr('Enter the emirate for a UAE address.', 'يرجى إدخال الإمارة للعنوان داخل الإمارات.');
    }
    return [$values, $errors];
}

function validate_uploads(array $values): array
{
    $documents = [];
    $errors = [];
    $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    foreach (document_labels() as $key => $label) {
        $condition = condition_for($key);
        if ($condition && ($values[$condition[0]] ?? null) !== $condition[1]) {
            continue;
        }
        $file = $_FILES[$key] ?? null;
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            if ($key !== 'fta_doc') {
                $errors[$key] = tr('Attach the applicable document.', 'يرجى إرفاق المستند المطلوب.');
            }
            continue;
        }
        if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name']) || !is_string($file['name'])
            || !is_uploaded_file($file['tmp_name']) || $file['size'] > FILE_LIMIT || $file['size'] < 1) {
            $errors[$key] = tr('Upload a PDF, JPG or PNG file up to 8 MB.', 'يرجى رفع ملف PDF أو JPG أو PNG بحجم لا يتجاوز 8 ميغابايت.');
            continue;
        }
        $name = basename(str_replace('\\', '/', $file['name']));
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = $finfo->file($file['tmp_name']);
        if (!isset($allowed[$extension]) || $mime !== $allowed[$extension]
            || ($mime !== 'application/pdf' && @getimagesize($file['tmp_name']) === false)) {
            $errors[$key] = tr('The file contents must match its PDF, JPG or PNG extension.', 'يجب أن يتطابق محتوى الملف مع امتداده PDF أو JPG أو PNG.');
            continue;
        }
        $name = mb_check_encoding($name, 'UTF-8') ? preg_replace('/[\p{C}]/u', '', $name) : '';
        $documents[$key] = [
            'temp' => $file['tmp_name'], 'name' => $name && mb_strlen($name) <= 255 ? $name : $key . '.' . $extension,
            'mime' => $mime, 'size' => $file['size'],
        ];
    }
    return [$documents, $errors];
}

function save_submission(string $type, string $key, array $values, array $documents): string
{
    $reference = 'AN-' . strtoupper(bin2hex(random_bytes(8)));
    $directory = private_directory();
    $saved = [];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $row = ['reference' => $reference, 'request_key' => $key, 'partner_type' => $type] + $values;
        $columns = implode(', ', array_keys($row));
        $placeholders = implode(', ', array_fill(0, count($row), '?'));
        query("INSERT INTO submissions ($columns) VALUES ($placeholders)", array_values($row));
        $id = $pdo->lastInsertId();
        foreach ($documents as $kind => $document) {
            $stored = bin2hex(random_bytes(24));
            $path = $directory . DIRECTORY_SEPARATOR . $stored;
            if (!move_uploaded_file($document['temp'], $path)) {
                throw new RuntimeException('Document storage failed.');
            }
            $saved[] = $path;
            if (DIRECTORY_SEPARATOR === '/' && !chmod($path, 0600)) {
                throw new RuntimeException('Document permissions could not be set.');
            }
            query(
                'INSERT INTO documents (submission_id, document_type, stored_name, original_name, mime_type, byte_size)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$id, $kind, $stored, $document['name'], $document['mime'], $document['size']]
            );
        }
        $pdo->commit();
        return $reference;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($saved as $path) {
            unlink($path);
        }
        if ($error instanceof PDOException && $error->getCode() === '23000') {
            $existing = query('SELECT reference FROM submissions WHERE request_key = ?', [$key])->fetchColumn();
            if ($existing !== false) {
                return $existing;
            }
        }
        throw $error;
    }
}
