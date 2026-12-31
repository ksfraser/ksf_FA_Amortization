-- ksf_FA_Amortization: loan register table
-- 0_ksf_amortization_loans

CREATE TABLE IF NOT EXISTS `0_ksf_amortization_loans` (
    `id`                     INT(11) NOT NULL AUTO_INCREMENT,
    `borrower_name`          VARCHAR(255) NOT NULL DEFAULT '',
    `borrower_type`          VARCHAR(32)   NOT NULL DEFAULT 'other',
    `registered_account_type` VARCHAR(16)  NOT NULL DEFAULT 'other',
    `person_id`              INT(11) DEFAULT NULL COMMENT 'FK to household person (age-ordered)',
    `person_code`            VARCHAR(32)   NOT NULL DEFAULT '' COMMENT 'Denormalized person code (1=oldest...N=youngest)',
    `start_date`             DATE          NOT NULL,
    `interest_rate`          DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    `principal`              DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `term_years`             INT(11)       NOT NULL DEFAULT 0,
    `payments_per_year`      INT(11)       NOT NULL DEFAULT 12,
    `number_of_payments`     INT(11)       NOT NULL DEFAULT 0,
    `contracted_payment`     DECIMAL(15,2) DEFAULT NULL,
    `regular_payment`        DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `status`                 VARCHAR(16)   NOT NULL DEFAULT 'active',
    -- Main GL accounts selected by user per role (sub-account suffix is calculated)
    `main_gl_liability`      VARCHAR(64) DEFAULT NULL COMMENT 'Main GL for loan liability reduction',
    `main_gl_interest`       VARCHAR(64) DEFAULT NULL COMMENT 'Main GL for interest expense',
    `main_gl_cash`           VARCHAR(64) DEFAULT NULL COMMENT 'Main GL for cash/bank credit',
    -- Calculated sub-account codes (system-generated, not user-editable)
    `sub_account_liability`  VARCHAR(64) DEFAULT NULL COMMENT 'Calculated sub-account for liability',
    `sub_account_interest`   VARCHAR(64) DEFAULT NULL COMMENT 'Calculated sub-account for interest',
    `sub_account_cash`       VARCHAR(64) DEFAULT NULL COMMENT 'Calculated sub-account for cash/bank',
    `created_at`             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`             DATETIME      DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `status` (`status`),
    KEY `borrower_name` (`borrower_name`),
    KEY `registered_account_type` (`registered_account_type`),
    KEY `person_code` (`person_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
