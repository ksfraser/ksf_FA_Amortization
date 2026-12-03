<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\App;

use ksfraser\FrontAccounting\Common\App\AbstractAppShell;
use ksfraser\FrontAccounting\Common\App\TabRegistration;

/**
 * AmortizationAppShell — registers the amortization tabs:
 *   - loans      (summary / data entry list)
 *   - loan_entry (new loan form)
 *
 * PHP 7.3 compatible.
 *
 * @package ksf_FA_Amortization
 * @since   1.0.0
 *
 * @BABOK Related: FR-AM-001 (app shell)
 */
class AmortizationAppShell extends AbstractAppShell
{
    public function __construct(string $defaultView = 'loans')
    {
        parent::__construct('amortization', 'index.php', 'view', $defaultView);
        $this->registerCoreTabs();
    }

    protected function registerCoreTabs(): void
    {
        $root = dirname(__DIR__, 5);

        $tabs = [
            ['key' => 'loans',       'label' => '&Loans',        'page' => 'loans.php',       'security' => 'SA_AMORTIZATION_VIEW'],
            ['key' => 'loan_entry',  'label' => '&New Loan',     'page' => 'loan_entry.php',  'security' => 'SA_AMORTIZATION_MANAGE'],
        ];

        $priority = 0;
        foreach ($tabs as $tab) {
            $pageFile = isset($tab['page']) && $tab['page'] !== null
                ? ($root . '/pages/' . $tab['page'])
                : null;
            $this->registerTab(new TabRegistration(
                $tab['key'],
                $tab['label'],
                $tab['security'],
                null,                      // no controller class; page-script SRP
                $priority,
                0,
                $pageFile,
                null,
                array()
            ));
            $priority += 10;
        }
    }
}
