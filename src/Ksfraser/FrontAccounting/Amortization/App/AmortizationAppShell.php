<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\App;

use ksfraser\FrontAccounting\Common\App\AbstractAppShell;
use ksfraser\FrontAccounting\Common\App\TabRegistration;
use Ksfraser\FrontAccounting\Amortization\Controller\BankAccountTabController;
use Ksfraser\FrontAccounting\Amortization\Controller\LoansTabController;
use Ksfraser\FrontAccounting\Amortization\Controller\SuffixMapTabController;

/**
 * AmortizationAppShell — registers the amortization CRUD tab.
 *
 * Single controller-backed tab (loans) with the summary table above and the
 * entry form below (the ProductAttributes / CRM / HRM summary+entry pattern).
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
        $tabs = [
            ['key' => 'loans', 'label' => '&Loans', 'controller' => LoansTabController::class,
             'security' => 'SA_AMORTIZATION_VIEW'],
            ['key' => 'suffix_map', 'label' => '&Suffix Map', 'controller' => SuffixMapTabController::class,
             'security' => 'SA_AMORTIZATION_ADMIN'],
            ['key' => 'bank_accounts', 'label' => '&Bank Accounts', 'controller' => BankAccountTabController::class,
             'security' => 'SA_AMORTIZATION_ADMIN'],
        ];

        $priority = 0;
        foreach ($tabs as $tab) {
            $this->registerTab(new TabRegistration(
                $tab['key'],
                $tab['label'],
                $tab['security'],
                $tab['controller'],
                $priority,
                0,
                null,
                null,
                array()
            ));
            $priority += 10;
        }
    }
}
