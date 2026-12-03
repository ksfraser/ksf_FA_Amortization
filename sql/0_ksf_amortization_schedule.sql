-- ksf_FA_Amortization: amortization schedule rows
-- 0_ksf_amortization_schedule

CREATE TABLE IF NOT EXISTS `0_ksf_amortization_schedule` (
    `id`                INT(11) NOT NULL AUTO_INCREMENT,
    `loan_id`           INT(11) NOT NULL,
    `payment_number`    INT(11) NOT NULL DEFAULT 0,
    `payment_date`      DATE    NOT NULL,
    `beginning_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `payment_amount`    DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `principal_payment` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `interest_payment`  DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `ending_balance`    DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `posted_to_gl`      TINYINT(1) NOT NULL DEFAULT 0,
    `trans_no`          INT(11) DEFAULT NULL,
    `trans_type`        INT(11) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `loan_id` (`loan_id`),
    KEY `payment_date` (`payment_date`),
    KEY `posted_to_gl` (`posted_to_gl`),
    CONSTRAINT `fk_schedule_loan` FOREIGN KEY (`loan_id`)
        REFERENCES `0_ksf_amortization_loans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
