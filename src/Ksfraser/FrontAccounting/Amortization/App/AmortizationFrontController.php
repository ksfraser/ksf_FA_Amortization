<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\App;

use ksfraser\FrontAccounting\Common\App\AbstractFrontController;

class AmortizationFrontController extends AbstractFrontController
{
    /**
     * @BABOK Related: FR-AM-001 (app shell / front controller)
     */
    public function __construct(
        AmortizationAppShell $appShell,
        string $fallbackSecurityArea,
        string $path_to_root
    ) {
        parent::__construct($appShell, $fallbackSecurityArea, $path_to_root);
    }
}
