<?php
declare(strict_types=1);

// Stub FA functions used by FaLoanRepository so the repository is unit-testable
// outside of FrontAccounting.
if (!function_exists('db_escape')) {
    function db_escape($value) {
        if (is_null($value)) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        return "'" . addslashes((string)$value) . "'";
    }
}
if (!function_exists('db_query')) {
    $GLOBALS['FA_DB_QUERY_LOG'] = array();
    function db_query($sql, $error_msg = false) {
        $GLOBALS['FA_DB_QUERY_LOG'][] = $sql;
        return true;
    }
}
if (!function_exists('db_fetch_assoc')) {
    function db_fetch_assoc($result) {
        $rows = $GLOBALS['FA_DB_FETCH_ROWS'] ?? array();
        $idx = &$GLOBALS['FA_DB_FETCH_IDX'];
        if ($idx < count($rows)) {
            return $rows[$idx++];
        }
        return false;
    }
}
if (!function_exists('db_insert_id')) {
    function db_insert_id($db, $table) {
        return 1;
    }
}

require_once __DIR__ . '/../vendor/autoload.php';
