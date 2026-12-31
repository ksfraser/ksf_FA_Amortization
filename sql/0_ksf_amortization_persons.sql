-- ksf_FA_Amortization: household persons for age-ordered person codes
-- 0_ksf_amortization_persons

CREATE TABLE IF NOT EXISTS `0_ksf_amortization_persons` (
    `id`          INT(11) NOT NULL AUTO_INCREMENT,
    `household_id` VARCHAR(64) NOT NULL DEFAULT '' COMMENT 'Household grouping key',
    `person_code`  INT(11) NOT NULL DEFAULT 0 COMMENT '1=oldest, 2=next, ... N=youngest',
    `first_name`   VARCHAR(100) NOT NULL DEFAULT '',
    `last_name`    VARCHAR(100) NOT NULL DEFAULT '',
    `birth_date`   DATE NOT NULL COMMENT 'Used for age ordering (oldest to youngest)',
    `is_active`    TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_household_person` (`household_id`, `person_code`),
    KEY `household_id` (`household_id`),
    KEY `person_code` (`person_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
