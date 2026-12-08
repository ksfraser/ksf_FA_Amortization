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
if (!function_exists('get_pref')) {
    function get_pref($name, $default = false) {
        $prefs = [
            'ksf_amortization_allow_alpha' => false,
        ];
        return $prefs[$name] ?? $default;
    }
}
if (!defined('TB_PREF')) {
    define('TB_PREF', '0_');
}

require_once __DIR__ . '/../vendor/autoload.php';

// Autoload the package's own source (root package not in vendor/)
spl_autoload_register(function ($class) {
    $prefix = 'ksfraser\\FrontAccounting\\Amortization\\';
    if (strpos($class, $prefix) === 0) {
        $relative = substr($class, strlen($prefix));
        $file = __DIR__ . '/../src/Ksfraser/FrontAccounting/Amortization/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
    // Autoload ksf_FA_Common classes (symlinked in vendor)
    $prefix2 = 'ksfraser\\FrontAccounting\\Common\\';
    if (strpos($class, $prefix2) === 0) {
        $relative = substr($class, strlen($prefix2));
        $file = __DIR__ . '/../vendor/ksfraser/ksf-fa-common/src/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
    // Autoload ksf_Amortization core classes (symlinked in vendor)
    $prefix3 = 'ksfraser\\Amortization\\';
    if (strpos($class, $prefix3) === 0) {
        $relative = substr($class, strlen($prefix3));
        $file = __DIR__ . '/../vendor/ksfraser/ksf-amortization/src/Ksfraser/Amortization/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
