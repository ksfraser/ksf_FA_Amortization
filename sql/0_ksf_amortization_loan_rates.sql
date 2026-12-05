-- ksf_FA_Amortization: loan rate periods (variable rate support)
-- 0_ksf_amortization_loan_rates

CREATE TABLE IF NOT EXISTS `0_ksf_amortization_loan_rates` (
    `id`          INT(11) NOT NULL AUTO_INCREMENT,
    `loan_id`     INT(11) NOT NULL,
    `effective_date` DATE    NOT NULL COMMENT 'Date this rate takes effect',
    `interest_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Annual interest rate %',
    `rate_type`   VARCHAR(16) NOT NULL DEFAULT 'variable' COMMENT 'fixed | variable | adjustment',
    `notes`       TEXT,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `loan_id` (`loan_id`),
    KEY `effective_date` (`effective_date`),
    KEY `loan_effective` (`loan_id`, `effective_date`),
    CONSTRAINT `fk_rates_loan` FOREIGN KEY (`loan_id`)
        REFERENCES `0_ksf_amortization_loans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed initial rate row matching the loan's start interest_rate (inserted by application on loan creation).
