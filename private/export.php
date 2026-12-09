<?php
declare(strict_types=1);

function xlsx_text(string $value): string
{
    $value = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';
    $value = preg_replace('/_(?=x[0-9A-Fa-f]{4}_)/', '_x005F_', $value) ?? '';
    return htmlspecialchars($value, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
}

function column_name(int $index): string
{
    return ($index >= 26 ? chr(64 + intdiv($index, 26)) : '') . chr(65 + $index % 26);
}

function worksheet_row($file, int $number, array $values): void
{
    $xml = '<row r="' . $number . '">';
    foreach (array_values($values) as $index => $value) {
        $letter = column_name($index);
        $xml .= '<c r="' . $letter . $number . '" t="inlineStr"><is><t xml:space="preserve">'
            . xlsx_text((string) $value) . '</t></is></c>';
    }
    if (fwrite($file, $xml . '</row>') === false) {
        throw new RuntimeException('Worksheet write failed.');
    }
}

function export_workbook(): void
{
    [, $where, $params] = admin_filters();
    $count = (int) query('SELECT COUNT(*) FROM submissions' . $where, $params)->fetchColumn();
    if ($count >= 1048576) {
        message_page('Narrow your export', 'Select a date range to fit the results within one Excel worksheet.', 422, true);
    }
    session_write_close();
    $directory = private_directory();
    $sheet = tempnam($directory, 'sheet-');
    $target = tempnam($directory, 'export-');
    try {
        if ($sheet === false || $target === false) {
            throw new RuntimeException('Export storage unavailable.');
        }
        $file = fopen($sheet, 'wb');
        if ($file === false) {
            throw new RuntimeException('Worksheet unavailable.');
        }
        try {
            $fields = fields();
            $headers = ['Reference', 'Partner type', 'Al Namariq company', 'Branch'];
            foreach ($fields as [$label]) {
                $headers[] = $label[0];
            }
            $headers = array_merge($headers, ['Status', 'Received (UAE)', 'Reviewed (UAE)', 'Reviewed by'], array_column(document_labels(), 0));
            fwrite($file, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
                . '<cols><col min="1" max="' . count($headers) . '" width="25" customWidth="1"/></cols><sheetData>');
            worksheet_row($file, 1, $headers);
            $sql = <<<'SQL'
                SELECT s.*, (SELECT email FROM admins WHERE id = s.reviewed_by) AS reviewer_email,
                    (SELECT original_name FROM documents WHERE submission_id = s.id AND document_type = 'registration_doc') AS registration_doc,
                    (SELECT original_name FROM documents WHERE submission_id = s.id AND document_type = 'vat_doc') AS vat_doc,
                    (SELECT original_name FROM documents WHERE submission_id = s.id AND document_type = 'fta_doc') AS fta_doc
                FROM submissions s
                SQL;
            $sql .= $where . ' ORDER BY created_at DESC, id DESC';
            $pdo = db();
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
            $statement = null;
            $index = 1;
            $companies = entities();
            $statusLabels = statuses();
            try {
                $statement = query($sql, $params);
                while ($row = $statement->fetch()) {
                    if ($index === 1048576) {
                        throw new RuntimeException('Worksheet row limit exceeded.');
                    }
                    $company = $companies[$row['entity_code']];
                    $values = [$row['reference'], ucfirst($row['partner_type']), $company['name'][0], $company['branch'][0]];
                    foreach ($fields as $key => [, $kind, $options]) {
                        $value = $row[$key];
                        $values[] = $kind === 'select'
                            ? ($options[$value ?? 'not_applicable'][0] ?? $value)
                            : $value;
                    }
                    array_push($values, $statusLabels[$row['status']][0], $row['created_at'], $row['reviewed_at'], $row['reviewer_email'],
                        $row['registration_doc'], $row['vat_doc'], $row['fta_doc']);
                    worksheet_row($file, ++$index, $values);
                }
            } finally {
                if ($statement) {
                    $statement->closeCursor();
                }
                $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
            }
            fwrite($file, '</sheetData><autoFilter ref="A1:' . column_name(count($headers) - 1) . $index . '"/></worksheet>');
        } finally {
            fclose($file);
        }

        $zip = new ZipArchive();
        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Workbook creation failed.');
        }
        $parts = [
            '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
            '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
                . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="Submissions" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
        ];
        foreach ($parts as $name => $xml) {
            $zip->addFromString($name, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . $xml);
        }
        if (!$zip->addFile($sheet, 'xl/worksheets/sheet1.xml') || !$zip->close()) {
            throw new RuntimeException('Workbook packaging failed.');
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="namariq-einvoicing-' . date('Y-m-d') . '.xlsx"');
        header('Content-Length: ' . filesize($target));
        readfile($target);
    } finally {
        if (is_string($sheet) && is_file($sheet)) {
            unlink($sheet);
        }
        if (is_string($target) && is_file($target)) {
            unlink($target);
        }
    }
    exit;
}
