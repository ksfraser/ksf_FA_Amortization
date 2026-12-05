<?php
declare(strict_types=1);

require_once __DIR__ . '/ComposerDependencies.php';
\ksfraser\FrontAccounting\Common\Utils\ComposerDependencies::ensure(__DIR__);

$autoload_path = dirname(__FILE__) . '/vendor/autoload.php';
if (file_exists($autoload_path)) {
    require_once $autoload_path;
}

define('SS_ksf_FA_Amortization', 202 << 8);
if (!defined('SA_AMORTIZATION_VIEW')) {
    define('SA_AMORTIZATION_VIEW', SS_ksf_FA_Amortization | 1);
    define('SA_AMORTIZATION_MANAGE', SS_ksf_FA_Amortization | 2);
    define('SA_AMORTIZATION_ADMIN', SS_ksf_FA_Amortization | 3);
}

/**
 * ksf_FA_Amortization Module Hooks for FrontAccounting
 *
 * FA adapter over ksfraser/ksf-amortization standalone business logic.
 *
 * @package ksf_FA_Amortization
 * @since   1.0.0
 *
 * @BABOK Related: FR-AM-001 (loan register)
 * @BABOK Related: FR-AM-002 (schedule calculation)
 * @BABOK Related: FR-AM-003 (GL journal entries)
 */
class hooks_ksf_FA_Amortization extends hooks
{
    var $module_name = 'ksf_FA_Amortization';
    var $version     = '1.0.0';

    /**
     * Define security areas and sections.
     *
     * @return array [$security_areas, $security_sections]
     *
     * @BABOK Related: FR-AM-010-001 (security areas)
     */
    function install_access() {
        $security_sections[SS_ksf_FA_Amortization] = _("Amortization");

        $security_areas['SA_AMORTIZATION_VIEW']   = array(SA_AMORTIZATION_VIEW,   _("View Loans"));
        $security_areas['SA_AMORTIZATION_MANAGE'] = array(SA_AMORTIZATION_MANAGE, _("Manage Loans"));
        $security_areas['SA_AMORTIZATION_ADMIN']  = array(SA_AMORTIZATION_ADMIN,  _("Administer Loans"));

        return array($security_areas, $security_sections);
    }

    /**
     * Activate extension — installs schema via update_databases().
     *
     * @param int    $company
     * @param bool   $check_only
     * @return bool
     *
     * @BABOK Related: FR-AM-001 (loan register schema)
     */
    function activate_extension($company, $check_only = true) {
        $this->ensure_composer_dependencies();

        if (!$check_only) {
            $updates = array(
                '0_ksf_amortization_loans.sql'        => array('ksf_amortization_loans'),
                '0_ksf_amortization_schedule.sql'     => array('ksf_amortization_schedule'),
                '0_ksf_amortization_loan_events.sql'  => array('ksf_amortization_loan_events'),
                '0_ksf_amortization_loan_rates.sql'   => array('ksf_amortization_loan_rates'),
                '0_ksf_amortization_gl_suffix_map.sql' => array('ksf_amortization_gl_suffix_map'),
                '0_ksf_amortization_gl_sub_account.sql'=> array('ksf_amortization_gl_sub_account'),
                '0_ksf_amortization_bank_accounts.sql'=> array('ksf_amortization_bank_accounts'),
            );
            $ok = $this->update_databases($company, $updates, false);
            return $ok;
        }

        return true;
    }

    /**
     * Deactivate extension — drops nothing by default (data preserved).
     *
     * @param int    $company
     * @param bool   $check_only
     * @return bool
     */
    function deactivate_extension($company, $check_only = true) {
        if ($check_only) {
            return parent::deactivate_extension($company, $check_only);
        }
        foreach (glob(__DIR__ . '/sql/*_uninstall.sql') as $file) {
            global $db_connections;
            $conn = $db_connections[($company == -1) ? 0 : $company];
            db_import($file, $conn);
        }
        remove_security_section(SS_ksf_FA_Amortization);
        return parent::deactivate_extension($company, $check_only);
    }

    /**
     * Register the amortization application tab under the GL menu.
     *
     * @BABOK Related: FR-AM-001 (app shell menu)
     */
    function install_options($app) {
        global $path_to_root;
        if ($app->id !== 'GL') {
            return;
        }
        $base = $path_to_root . '/modules/' . $this->module_name . '/index.php';
        $app->add_rapp_function(
            3, _("Loans"), $base . '?view=loans', SA_AMORTIZATION_VIEW, MENU_GL
        );
    }

    /**
     * Advertise module capabilities for discovery protocol.
     *
     * @return array
     */
    protected function _getAdvertisedValues(): array {
        return array(
            'amortization.hooks_version' => '1.0',
            'amortization.module_version' => '1.0.0',
            'amortization.features' => array('loans', 'schedule', 'gl_posting', 'variable_rates', 'sub_account_gl'),
        );
    }

    public function getModuleConstants(&$data, $opts = null) {
        /**
         * @BABOK Related: FR-AM-001 (module constants discovery)
         */
        $data['constants'] = array(
            'AMORTIZATION_MODULE_NAME' => $this->module_name,
            'SA_AMORTIZATION_VIEW' => SA_AMORTIZATION_VIEW,
            'SA_AMORTIZATION_MANAGE' => SA_AMORTIZATION_MANAGE,
            'SA_AMORTIZATION_ADMIN' => SA_AMORTIZATION_ADMIN,
        );
        $data['_module'] = $this->module_name;
        return $data['constants'];
    }

    public function getModuleCapabilities(&$data, $opts = null) {
        /**
         * @BABOK Related: FR-AM-001 (module capabilities discovery)
         */
        $data['capabilities'] = array(
            'loan_create' => array('description' => 'Create loans', 'methods' => ['CREATE_LOAN', 'LOAN_CREATED']),
            'loan_search' => array('description' => 'Search loans', 'methods' => ['SEARCH_LOAN', 'LOAN_FOUND']),
            'schedule_calculate' => array('description' => 'Calculate schedule', 'methods' => ['CALCULATE_SCHEDULE', 'SCHEDULE_CALCULATED']),
            'glsubaccount_calculate' => array('description' => 'Calculate GL sub-account code', 'methods' => ['GLSUBACCOUNT_CALCULATE', 'GLSUBACCOUNT_CALCULATED']),
            'glsubaccount_peek' => array('description' => 'Peek next GL sub-account instance', 'methods' => ['GLSUBACCOUNT_PEEK', 'GLSUBACCOUNT_PEEKED']),
            'glsubaccount_list_suffix_map' => array('description' => 'List GL suffix map entries', 'methods' => ['GLSUBACCOUNT_LIST_SUFFIX_MAP', 'GLSUBACCOUNT_SUFFIX_MAP_LISTED']),
            'suffix_map_admin' => array('description' => 'Administer GL suffix map', 'methods' => ['SUFFIX_MAP_LIST', 'SUFFIX_MAP_UPDATE']),
        );
        $data['_module'] = $this->module_name;
        return $data['capabilities'];
    }

    public function hasCapability(&$data, $opts = null) {
        /**
         * @BABOK Related: FR-AM-001 (capability discovery)
         */
        $cap = is_array($opts) ? ($opts['capability'] ?? null) : null;
        if ($cap === null && isset($data['capability'])) {
            $cap = $data['capability'];
        }
        $available = array_keys($this->getModuleCapabilities($data)['capabilities'] ?? array());
        $data['has_capability'] = in_array($cap, $available, true);
        return $data['has_capability'];
    }

    public function respondToCapabilityRequest(&$data, $opts = null) {
        /**
         * @BABOK Related: FR-AM-001 (capability discovery response)
         */
        $cap = is_array($opts) ? ($opts['capability'] ?? null) : (isset($data['capability']) ? $data['capability'] : null);
        if ($cap === null || !$this->hasCapability($data, array('capability' => $cap))) {
            $data['supported'] = false;
            return;
        }
        $data['supported'] = true;
        $data['module'] = $this->module_name;
    }

    /**
     * Ensure composer dependencies (vendor/) exist.
     *
     * @return void
     */
    private function ensure_composer_dependencies() {
        $module_dir = dirname(__FILE__);
        $autoload_path = $module_dir . '/vendor/autoload.php';
        if (file_exists($autoload_path)) {
            return;
        }
        $composer_path = $module_dir . '/composer.json';
        if (!file_exists($composer_path)) {
            return;
        }
        chdir($module_dir);
        $output = array();
        $return_code = 0;
        exec('composer install --no-interaction --prefer-dist 2>&1', $output, $return_code);
        if ($return_code !== 0) {
            error_log('ksf_FA_Amortization: composer install failed: ' . implode("\n", $output));
        }
    }

    /**
     * GLSUBACCOUNT_CALCULATE responder — calculate a GL sub-account code.
     *
     * Payload in:  ['main_gl' => string, 'person_code' => string, 'account_type' => string]
     * Payload out: ['result' => GlSubAccountDto array, 'success' => bool]
     *
     * @param array &$data Modified by reference
     * @param array|null $opts
     * @return void
     *
     * @BABOK Related: FR-AM-009-002 (calculate sub-account code)
     */
    public function GLSUBACCOUNT_CALCULATE(&$data, $opts = null) {
        $autoload = __DIR__ . '/vendor/autoload.php';
        if (!file_exists($autoload)) {
            $data['error'] = 'Composer autoloader not found';
            $data['success'] = false;
            return;
        }
        require_once $autoload;

        $mainGl = $data['main_gl'] ?? '';
        $personCode = $data['person_code'] ?? '';
        $accountType = $data['account_type'] ?? '';

        if ($mainGl === '' || $personCode === '' || $accountType === '') {
            $data['error'] = 'main_gl, person_code, and account_type are required';
            $data['success'] = false;
            return;
        }

        try {
            $service = new \Ksfraser\FrontAccounting\Amortization\Service\FaGlSubAccountService(TB_PREF);
            $result = $service->calculate($mainGl, $personCode, $accountType);
            $data['result'] = $result->toArray();
            $data['success'] = true;
        } catch (\Exception $e) {
            $data['error'] = $e->getMessage();
            $data['success'] = false;
        }
    }

    /**
     * GLSUBACCOUNT_PEEK responder — peek next GL sub-account instance without persisting.
     *
     * Payload in:  ['main_gl' => string, 'person_code' => string, 'account_type' => string]
     * Payload out: ['result' => GlSubAccountDto array, 'success' => bool]
     *
     * @param array &$data Modified by reference
     * @param array|null $opts
     * @return void
     *
     * @BABOK Related: FR-AM-009-002 (peek sub-account code)
     */
    public function GLSUBACCOUNT_PEEK(&$data, $opts = null) {
        $autoload = __DIR__ . '/vendor/autoload.php';
        if (!file_exists($autoload)) {
            $data['error'] = 'Composer autoloader not found';
            $data['success'] = false;
            return;
        }
        require_once $autoload;

        $mainGl = $data['main_gl'] ?? '';
        $personCode = $data['person_code'] ?? '';
        $accountType = $data['account_type'] ?? '';

        if ($mainGl === '' || $personCode === '' || $accountType === '') {
            $data['error'] = 'main_gl, person_code, and account_type are required';
            $data['success'] = false;
            return;
        }

        try {
            $service = new \Ksfraser\FrontAccounting\Amortization\Service\FaGlSubAccountService(TB_PREF);
            $result = $service->peek($mainGl, $personCode, $accountType);
            $data['result'] = $result->toArray();
            $data['success'] = true;
        } catch (\Exception $e) {
            $data['error'] = $e->getMessage();
            $data['success'] = false;
        }
    }

    /**
     * GLSUBACCOUNT_LIST_SUFFIX_MAP responder — list all active suffix map entries.
     *
     * Payload out: ['result' => [GlSuffixMapDto array, ...], 'success' => bool]
     *
     * @param array &$data Modified by reference
     * @param array|null $opts
     * @return void
     *
     * @BABOK Related: FR-AM-009-003 (suffix mapping alpha vs numeric)
     */
    public function GLSUBACCOUNT_LIST_SUFFIX_MAP(&$data, $opts = null) {
        $autoload = __DIR__ . '/vendor/autoload.php';
        if (!file_exists($autoload)) {
            $data['error'] = 'Composer autoloader not found';
            $data['success'] = false;
            return;
        }
        require_once $autoload;

        try {
            $service = new \Ksfraser\FrontAccounting\Amortization\Service\FaGlSubAccountService(TB_PREF);
            $map = $service->listSuffixMap();
            $result = array();
            foreach ($map as $entry) {
                $result[] = $entry->toArray();
            }
            $data['result'] = $result;
            $data['success'] = true;
        } catch (\Exception $e) {
            $data['error'] = $e->getMessage();
            $data['success'] = false;
        }
    }

    /**
     * SUFFIX_MAP_LIST responder — list all active suffix map entries.
     *
     * Payload out: ['result' => [GlSuffixMapDto array, ...], 'success' => bool]
     *
     * @param array &$data Modified by reference
     * @param array|null $opts
     * @return void
     *
     * @BABOK Related: FR-AM-009-003 (suffix mapping list)
     */
    public function SUFFIX_MAP_LIST(&$data, $opts = null) {
        $autoload = __DIR__ . '/vendor/autoload.php';
        if (!file_exists($autoload)) {
            $data['error'] = 'Composer autoloader not found';
            $data['success'] = false;
            return;
        }
        require_once $autoload;

        try {
            $service = new \Ksfraser\FrontAccounting\Amortization\Service\FaGlSubAccountService(TB_PREF);
            $map = $service->listSuffixMap();
            $result = array();
            foreach ($map as $entry) {
                $result[] = $entry->toArray();
            }
            $data['result'] = $result;
            $data['success'] = true;
        } catch (\Exception $e) {
            $data['error'] = $e->getMessage();
            $data['success'] = false;
        }
    }

    /**
     * SUFFIX_MAP_UPDATE responder — upsert a suffix map entry.
     *
     * Payload in: ['account_type' => string, 'suffix_alpha' => string|null,
     *   'suffix_numeric' => int|null, 'sort_order' => int, 'is_active' => bool]
     * Payload out: ['success' => bool, 'id' => int|null]
     *
     * @param array &$data Modified by reference
     * @param array|null $opts
     * @return void
     *
     * @BABOK Related: FR-AM-009-003 (suffix mapping update)
     */
    public function SUFFIX_MAP_UPDATE(&$data, $opts = null) {
        $autoload = __DIR__ . '/vendor/autoload.php';
        if (!file_exists($autoload)) {
            $data['error'] = 'Composer autoloader not found';
            $data['success'] = false;
            return;
        }
        require_once $autoload;

        global $db;
        try {
            $accountType = $data['account_type'] ?? '';
            $suffixAlpha = $data['suffix_alpha'] ?? null;
            $suffixNumeric = isset($data['suffix_numeric']) && $data['suffix_numeric'] !== ''
                ? (int) $data['suffix_numeric'] : null;
            $sortOrder = (int) ($data['sort_order'] ?? 0);
            $isActive = !empty($data['is_active']) ? 1 : 0;

            if ($accountType === '') {
                $data['error'] = 'account_type is required';
                $data['success'] = false;
                return;
            }

            // Upsert by account_type
            $existing = $this->findSuffixMapRow($accountType);
            if ($existing) {
                db_query("UPDATE " . TB_PREF . "ksf_amortization_gl_suffix_map SET
                    suffix_alpha = " . db_escape($suffixAlpha) . ",
                    suffix_numeric = " . ($suffixNumeric !== null ? (int) $suffixNumeric : 'NULL') . ",
                    sort_order = " . (int) $sortOrder . ",
                    is_active = " . (int) $isActive . ",
                    updated_at = NOW()
                    WHERE account_type = " . db_escape($accountType),
                    'Could not update suffix map entry');
                $data['id'] = $existing['id'];
            } else {
                db_query("INSERT INTO " . TB_PREF . "ksf_amortization_gl_suffix_map
                    (account_type, suffix_alpha, suffix_numeric, sort_order, is_active, created_at)
                    VALUES (
                        " . db_escape($accountType) . ",
                        " . db_escape($suffixAlpha) . ",
                        " . ($suffixNumeric !== null ? (int) $suffixNumeric : 'NULL') . ",
                        " . (int) $sortOrder . ",
                        " . (int) $isActive . ",
                        NOW()
                    )",
                    'Could not insert suffix map entry');
                $data['id'] = (int) db_insert_id($db, TB_PREF . 'ksf_amortization_gl_suffix_map');
            }
            $data['success'] = true;
        } catch (\Exception $e) {
            $data['error'] = $e->getMessage();
            $data['success'] = false;
        }
    }

    /**
     * Find a suffix map row by account type.
     *
     * @param string $accountType
     * @return array|null
     */
    private function findSuffixMapRow(string $accountType) {
        global $db;
        $sql = "SELECT id FROM " . TB_PREF . "ksf_amortization_gl_suffix_map
            WHERE account_type = " . db_escape($accountType) . " LIMIT 1";
        $res = db_query($sql, 'Could not fetch suffix map row');
        return $res ? db_fetch_assoc($res) : null;
    }
}
