<?php
declare(strict_types=1);

function entities(): array
{
    return [
        'sharjah' => [
            'name' => ['AL NAMARIQ BLDG. MAT. TR. CO. LTD.', 'شركة النماريق لتجارة مواد البناء المحدودة'],
            'branch' => ['Sharjah / Ajman / Al Ain / Jurf / Abu Dhabi', 'الشارقة / عجمان / العين / الجرف / أبوظبي'],
            'license' => '120254',
            'authority' => ['Sharjah Economic Development Department', 'دائرة التنمية الاقتصادية بالشارقة'],
            'trn' => '100257301000003', 'tin' => '1000123040', 'peppol' => '0235:1000123040',
            'address' => ['Shop No. 09, 10, 11 & 12, Al Qasmiah Building, Caterpillar, Industrial Area No. 2, Sharjah, UAE.',
                'المحلات 09 و10 و11 و12، مبنى القاسمية، كاتربيلر، المنطقة الصناعية رقم 2، الشارقة، الإمارات العربية المتحدة.'],
            'po_box' => '25569',
        ],
        'dubai' => [
            'name' => ['AL NAMARIQ BUILDING MATERIAL TRADING L.L.C.', 'النماريق لتجارة مواد البناء ذ.م.م'],
            'branch' => ['Al Quoz / Rashidiya', 'القوز / الراشدية'],
            'trn' => '100257301000003', 'tin' => '1002780581', 'peppol' => '1002780581',
            'address' => ['10th Street, Al Quoz Industrial Area 2, Al Quoz, Dubai, UAE.',
                'شارع 10، منطقة القوز الصناعية 2، القوز، دبي، الإمارات العربية المتحدة.'],
        ],
    ];
}

function available_entities(string $type): array
{
    return $type === 'supplier' ? array_intersect_key(entities(), ['sharjah' => true]) : entities();
}

function groups(): array
{
    return [
        'business' => ['legal_name', 'registration_type', 'registration_number', 'issuing_authority'],
        'tax' => ['vat_registered', 'trn', 'einvoice_status', 'tin', 'peppol_id', 'beneficiary_trn', 'mandatory_date', 'expected_date'],
        'address' => ['address_line', 'street', 'city', 'emirate', 'country'],
        'contact' => ['contact_person', 'contact_date', 'contact_email', 'contact_phone'],
    ];
}

function fields(): array
{
    $yesNo = ['yes' => ['Yes', 'نعم'], 'no' => ['No', 'لا']];
    return [
        'legal_name' => [['Legal name', 'الاسم القانوني'], 'text', 200, true],
        'registration_type' => [['Registration ID type', 'نوع وثيقة التسجيل'], 'select', [
            'trade_license' => ['Trade licence', 'رخصة تجارية'],
            'emirates_id' => ['Emirates ID', 'الهوية الإماراتية'],
            'passport' => ['Passport', 'جواز سفر'],
        ], true],
        'registration_number' => [['Registration ID number', 'رقم وثيقة التسجيل'], 'text', 80, true],
        'issuing_authority' => [['Issuing authority', 'جهة الإصدار'], 'text', 160, true],
        'vat_registered' => [['Are you VAT registered?', 'هل أنت مسجل في ضريبة القيمة المضافة؟'], 'select', $yesNo, true],
        'trn' => [['VAT registration number (TRN)', 'رقم التسجيل الضريبي (TRN)'], 'text', 15, true],
        'einvoice_status' => [['E-invoicing registration status', 'حالة التسجيل في الفوترة الإلكترونية'], 'select', [
            'registered' => ['Registered / TIN issued', 'مسجل / صدر رقم التعريف الضريبي'],
            'pending' => ['In progress', 'قيد الإجراء'],
            'not_registered' => ['Not registered', 'غير مسجل'],
        ], true],
        'tin' => [['FTA-issued e-invoicing TIN', 'رقم التعريف الضريبي للفوترة الإلكترونية (TIN)'], 'text', 40, true],
        'peppol_id' => [['Peppol ID / electronic address scheme ID', 'معرّف Peppol / معرّف مخطط العنوان الإلكتروني'], 'text', 150, false],
        'beneficiary_trn' => [['Beneficiary ID (TRN)', 'معرّف المستفيد (TRN)'], 'text', 15, false],
        'mandatory_date' => [['Mandatory go-live date', 'تاريخ التطبيق الإلزامي'], 'select', [
            '2027-01-01' => ['1 January 2027', '1 يناير 2027'],
            '2027-07-01' => ['1 July 2027', '1 يوليو 2027'],
            'not_applicable' => ['Not applicable / not yet determined', 'لا ينطبق / لم يتحدد بعد'],
        ], true],
        'expected_date' => [['Expected e-invoicing go-live date', 'التاريخ المتوقع لبدء الفوترة الإلكترونية'], 'date', 10, false],
        'address_line' => [['Address line 1', 'سطر العنوان الأول'], 'text', 200, true],
        'street' => [['Street', 'الشارع'], 'text', 160, true],
        'city' => [['City', 'المدينة'], 'text', 100, true],
        'emirate' => [['Emirate / state / region', 'الإمارة / الولاية / المنطقة'], 'text', 100, false],
        'country' => [['Country', 'الدولة'], 'text', 100, true],
        'contact_person' => [['Contact person', 'الشخص المسؤول للتواصل'], 'text', 160, true],
        'contact_date' => [['Date', 'التاريخ'], 'date', 10, true],
        'contact_email' => [['Email', 'البريد الإلكتروني'], 'email', 254, true],
        'contact_phone' => [['Contact number', 'رقم التواصل'], 'tel', 40, true],
    ];
}

function document_labels(): array
{
    return [
        'registration_doc' => ['Trade licence / Emirates ID / passport', 'الرخصة التجارية / الهوية الإماراتية / جواز السفر'],
        'vat_doc' => ['Latest VAT registration certificate', 'أحدث شهادة تسجيل في ضريبة القيمة المضافة'],
        'fta_doc' => ['FTA document showing TIN / electronic address', 'مستند الهيئة الاتحادية للضرائب الذي يوضح رقم التعريف / العنوان الإلكتروني'],
    ];
}

function statuses(): array
{
    return [
        'pending' => ['Pending', 'قيد المراجعة'],
        'verified' => ['Verified', 'تم التحقق'],
        'rejected' => ['Rejected', 'مرفوض'],
    ];
}

