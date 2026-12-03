-- ksf_FA_Amortization: loan register table
-- 0_ksf_amortization_loans

CREATE TABLE IF NOT EXISTS `0_ksf_amortization_loans` (
    `id`             INT(11) NOT NULL AUTO_INCREMENT,
    `borrower_name`  VARCHAR(255) NOT NULL DEFAULT '',
    `borrower_type`  VARCHAR(32)   NOT NULL DEFAULT 'other',
    `start_date`     DATE          NOT NULL,
    `interest_rate`  DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
    `principal`      DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `term_years`     INT(11)       NOT NULL DEFAULT 0,
    `payments_per_year` INT(11)   NOT NULL DEFAULT 12,
    `number_of_payments` INT(11)  NOT NULL DEFAULT 0,
    `contracted_payment` DECIMAL(15,2) DEFAULT NULL,
    `regular_payment`  DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `status`         VARCHAR(16)   NOT NULL DEFAULT 'active',
    `loan_liability_account`  VARCHAR(64) DEFAULT NULL COMMENT 'GL account for principal reduction',
    `interest_expense_account` VARCHAR(64) DEFAULT NULL COMMENT 'GL account for interest expense',
    `cash_bank_account`       VARCHAR(64) DEFAULT NULL COMMENT 'GL account for cash/bank credit',
    `created_at`     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME      DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `status` (`status`),
    KEY `borrower_name` (`borrower_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
