SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(64) NOT NULL,
    email VARCHAR(190) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'storekeeper', 'cleaner') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    session_version INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_active (role, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ambulances (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(80) NOT NULL,
    registration_number VARCHAR(32) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ambulances_code (code),
    KEY idx_ambulances_active_code (is_active, code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_product_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS measurement_units (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    symbol VARCHAR(20) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_measurement_units_name (name),
    UNIQUE KEY uq_measurement_units_symbol (symbol)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(180) NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    unit_id BIGINT UNSIGNED NOT NULL,
    description TEXT NULL,
    current_stock DECIMAL(12,3) NOT NULL DEFAULT 0.000,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES product_categories (id),
    CONSTRAINT fk_products_unit FOREIGN KEY (unit_id) REFERENCES measurement_units (id),
    CONSTRAINT chk_products_non_negative_stock CHECK (current_stock >= 0.000),
    KEY idx_products_active_name (is_active, name),
    KEY idx_products_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_receipts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    quantity DECIMAL(12,3) NOT NULL,
    is_correction TINYINT(1) NOT NULL DEFAULT 0,
    note VARCHAR(500) NULL,
    received_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_stock_receipts_product FOREIGN KEY (product_id) REFERENCES products (id),
    CONSTRAINT fk_stock_receipts_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT chk_stock_receipts_non_zero CHECK (quantity <> 0.000),
    KEY idx_stock_receipts_received_at (received_at),
    KEY idx_stock_receipts_product_received (product_id, received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_issues (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ambulance_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    quantity DECIMAL(12,3) NOT NULL,
    issued_at DATETIME NOT NULL,
    is_cancelled TINYINT(1) NOT NULL DEFAULT 0,
    cancelled_at DATETIME NULL,
    cancelled_by_user_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_stock_issues_ambulance FOREIGN KEY (ambulance_id) REFERENCES ambulances (id),
    CONSTRAINT fk_stock_issues_product FOREIGN KEY (product_id) REFERENCES products (id),
    CONSTRAINT fk_stock_issues_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_stock_issues_cancelled_by FOREIGN KEY (cancelled_by_user_id) REFERENCES users (id),
    CONSTRAINT chk_stock_issues_positive_qty CHECK (quantity > 0.000),
    KEY idx_stock_issues_issued_at (issued_at),
    KEY idx_stock_issues_ambulance_issued (ambulance_id, issued_at),
    KEY idx_stock_issues_product_issued (product_id, issued_at),
    KEY idx_stock_issues_user_issued (user_id, issued_at),
    KEY idx_stock_issues_cancelled_issued (is_cancelled, issued_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_issue_audits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    stock_issue_id BIGINT UNSIGNED NOT NULL,
    changed_by_user_id BIGINT UNSIGNED NOT NULL,
    action ENUM('updated', 'cancelled') NOT NULL,
    old_ambulance_id BIGINT UNSIGNED NOT NULL,
    new_ambulance_id BIGINT UNSIGNED NOT NULL,
    old_product_id BIGINT UNSIGNED NOT NULL,
    new_product_id BIGINT UNSIGNED NOT NULL,
    old_quantity DECIMAL(12,3) NOT NULL,
    new_quantity DECIMAL(12,3) NOT NULL,
    old_issued_at DATETIME NOT NULL,
    new_issued_at DATETIME NOT NULL,
    reason VARCHAR(500) NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_issue_audits_issue FOREIGN KEY (stock_issue_id) REFERENCES stock_issues (id),
    CONSTRAINT fk_issue_audits_user FOREIGN KEY (changed_by_user_id) REFERENCES users (id),
    CONSTRAINT fk_issue_audits_old_amb FOREIGN KEY (old_ambulance_id) REFERENCES ambulances (id),
    CONSTRAINT fk_issue_audits_new_amb FOREIGN KEY (new_ambulance_id) REFERENCES ambulances (id),
    CONSTRAINT fk_issue_audits_old_prod FOREIGN KEY (old_product_id) REFERENCES products (id),
    CONSTRAINT fk_issue_audits_new_prod FOREIGN KEY (new_product_id) REFERENCES products (id),
    KEY idx_issue_audits_issue_changed (stock_issue_id, changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_ledger (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    operation_type ENUM('receipt', 'receipt_correction', 'issue', 'issue_edit_adjustment', 'issue_cancel') NOT NULL,
    reference_id BIGINT UNSIGNED NOT NULL,
    quantity_delta DECIMAL(12,3) NOT NULL,
    stock_after DECIMAL(12,3) NOT NULL,
    description VARCHAR(255) NOT NULL,
    occurred_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_ledger_product FOREIGN KEY (product_id) REFERENCES products (id),
    CONSTRAINT fk_ledger_user FOREIGN KEY (user_id) REFERENCES users (id),
    KEY idx_ledger_occurred_at (occurred_at),
    KEY idx_ledger_product_occurred (product_id, occurred_at),
    KEY idx_ledger_user_occurred (user_id, occurred_at),
    KEY idx_ledger_op_occurred (operation_type, occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cleaning_sections (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(500) NULL,
    is_required TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT UNSIGNED NOT NULL DEFAULT 100,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cleaning_sections_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cleaning_tasks (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    section_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    is_periodic TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT UNSIGNED NOT NULL DEFAULT 100,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    CONSTRAINT fk_cleaning_tasks_section FOREIGN KEY (section_id) REFERENCES cleaning_sections (id),
    UNIQUE KEY uq_cleaning_tasks_section_name (section_id, name),
    KEY idx_cleaning_tasks_active_sort (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cleaning_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ambulance_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    work_date DATE NOT NULL,
    started_at TIME NOT NULL,
    ended_at TIME NOT NULL,
    ends_next_day TINYINT(1) NOT NULL DEFAULT 0,
    duration_minutes SMALLINT UNSIGNED NOT NULL,
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_cleaning_logs_ambulance FOREIGN KEY (ambulance_id) REFERENCES ambulances (id),
    CONSTRAINT fk_cleaning_logs_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT chk_cleaning_logs_duration CHECK (duration_minutes > 0),
    KEY idx_cleaning_logs_work_date (work_date),
    KEY idx_cleaning_logs_ambulance_date (ambulance_id, work_date),
    KEY idx_cleaning_logs_user_date (user_id, work_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cleaning_log_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cleaning_log_id BIGINT UNSIGNED NOT NULL,
    task_id BIGINT UNSIGNED NOT NULL,
    section_name_snapshot VARCHAR(120) NOT NULL,
    task_name_snapshot VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_cleaning_log_items_log FOREIGN KEY (cleaning_log_id) REFERENCES cleaning_logs (id) ON DELETE CASCADE,
    CONSTRAINT fk_cleaning_log_items_task FOREIGN KEY (task_id) REFERENCES cleaning_tasks (id),
    UNIQUE KEY uq_cleaning_log_items_unique (cleaning_log_id, task_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cleaning_log_audits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cleaning_log_id BIGINT UNSIGNED NOT NULL,
    changed_by_user_id BIGINT UNSIGNED NOT NULL,
    previous_payload_json LONGTEXT NOT NULL,
    new_payload_json LONGTEXT NOT NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_cleaning_log_audits_log FOREIGN KEY (cleaning_log_id) REFERENCES cleaning_logs (id),
    CONSTRAINT fk_cleaning_log_audits_user FOREIGN KEY (changed_by_user_id) REFERENCES users (id),
    KEY idx_cleaning_log_audits_log_changed (cleaning_log_id, changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;