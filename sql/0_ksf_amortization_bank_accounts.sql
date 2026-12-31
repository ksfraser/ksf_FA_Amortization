-- ksf_FA_Amortization: bank accounts for funds transfer
-- 0_ksf_amortization_bank_accounts

CREATE TABLE IF NOT EXISTS `0_ksf_amortization_bank_accounts` (
    `id`          INT(11) NOT NULL AUTO_INCREMENT,
    `account_name` VARCHAR(100) NOT NULL DEFAULT '' COMMENT 'Human-readable bank account name',
    `gl_account`   VARCHAR(64) NOT NULL DEFAULT '' COMMENT 'GL account code for this bank account',
    `account_number` VARCHAR(50) DEFAULT NULL COMMENT 'Bank account number',
    `routing_number` VARCHAR(50) DEFAULT NULL COMMENT 'Bank routing number',
    `is_active`    TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Whether this account can be used',
    `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_gl_account` (`gl_account`),
    KEY `is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
