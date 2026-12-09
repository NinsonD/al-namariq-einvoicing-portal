CREATE TABLE admins (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE submissions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    reference CHAR(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    request_key CHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    partner_type ENUM('customer','supplier') NOT NULL,
    entity_code ENUM('sharjah','dubai') NOT NULL,
    legal_name VARCHAR(200) NOT NULL,
    registration_type ENUM('trade_license','emirates_id','passport') NOT NULL,
    registration_number VARCHAR(80) NOT NULL,
    issuing_authority VARCHAR(160) NOT NULL,
    vat_registered ENUM('yes','no') NOT NULL,
    trn CHAR(15) NULL,
    einvoice_status ENUM('registered','pending','not_registered') NOT NULL,
    tin VARCHAR(40) NULL,
    peppol_id VARCHAR(150) NULL,
    beneficiary_trn CHAR(15) NULL,
    address_line VARCHAR(200) NOT NULL,
    street VARCHAR(160) NOT NULL,
    city VARCHAR(100) NOT NULL,
    emirate VARCHAR(100) NULL,
    country VARCHAR(100) NOT NULL,
    mandatory_date DATE NULL,
    expected_date DATE NULL,
    contact_person VARCHAR(160) NOT NULL,
    contact_date DATE NOT NULL,
    contact_email VARCHAR(254) NOT NULL,
    contact_phone VARCHAR(40) NOT NULL,
    status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME NULL,
    reviewed_by INT UNSIGNED NULL,
    review_version INT UNSIGNED NOT NULL DEFAULT 0,
    INDEX submissions_date (created_at, id),
    INDEX submissions_type_entity (partner_type, entity_code, created_at),
    INDEX submissions_trn (trn),
    INDEX submissions_tin (tin),
    CONSTRAINT submissions_admin_fk FOREIGN KEY (reviewed_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE documents (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    submission_id BIGINT UNSIGNED NOT NULL,
    document_type ENUM('registration_doc','vat_doc','fta_doc') NOT NULL,
    stored_name CHAR(48) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(32) NOT NULL,
    byte_size INT UNSIGNED NOT NULL,
    UNIQUE KEY documents_submission_type (submission_id, document_type),
    CONSTRAINT documents_submission_fk FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rate_limits (
    bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    hits INT UNSIGNED NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX rate_limits_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
