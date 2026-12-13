<?php
/**
 * ksf_FA_Amortization — single front controller for the amortization app.
 *
 * URL shape
 * ---------
 *   index.php                                default tab (loans)
 *   index.php?view=loans                     read the loans tab
 *   index.php?view=loan_entry                new-loan entry form
 *   index.php?view=loans&page=3              tab + pager position
 *
 * Two-phase bootstrap per FA convention:
 *   phase A (global scope) — compute security area, include session.inc,
 *   add_access_extensions(), include ui.inc.
 *   phase B — $frontController->run() boots the shell, renders the menu,
 *   enforces access, and dispatches.
 *
 * @package ksf_FA_Amortization
 * @since   1.0.0
 *
 * @BABOK Related: FR-AM-001 (app shell / front controller)
 */

chdir(__DIR__);

if (file_exists(__DIR__ . '/bootstrap.php')) {
    require_once __DIR__ . '/bootstrap.php';
}

// Ensure Composer autoloader is registered before instantiating app classes.
// hooks.php (loaded via session.inc below) also calls ComposerDependencies::ensure(),
// but index.php instantiates AmortizationFrontController/AmortizationAppShell
// *before* session.inc is included, so the autoloader must be available here.
require_once __DIR__ . '/ComposerDependencies.php';
\ksfraser\FrontAccounting\Amortization\Utils\ComposerDependencies::ensure(__DIR__);
$autoload_path = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload_path)) {
    require_once $autoload_path;
}

$path_to_root = '../..';

$frontController = new \Ksfraser\FrontAccounting\Amortization\App\AmortizationFrontController(
    new \Ksfraser\FrontAccounting\Amortization\App\AmortizationAppShell(),
    'SA_AMORTIZATION_VIEW',
    $path_to_root
);

// Phase A (global scope).
$page_security = $frontController->getSecurityArea();
include_once($path_to_root . "/includes/session.inc");
add_access_extensions();
include_once($path_to_root . "/includes/ui.inc");

// AJAX endpoint: PERSON_CODE_LIST responder via hook_invoke.
// Returns JSON array of person_code => label for dynamic DDL population.
if (!empty($_GET['action']) && $_GET['action'] === 'person_codes') {
    $data = ['entity_type' => $_GET['entity_type'] ?? ''];
    hook_invoke('ksf_FA_Amortization', 'PERSON_CODE_LIST', $data);
    header('Content-Type: application/json');
    echo json_encode($data['result'] ?? [], JSON_UNESCAPED_UNICODE);
    exit;
}

// Phase B.
$frontController->run();
