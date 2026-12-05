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
}
