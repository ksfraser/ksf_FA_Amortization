<?php
declare(strict_types=1);

namespace Tests\Unit;

use Ksfraser\FrontAccounting\Amortization\App\AmortizationFrontController;
use Ksfraser\FrontAccounting\Amortization\App\AmortizationAppShell;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: FR-AM-001 (front controller)
 */
class AmortizationFrontControllerTest extends TestCase
{
    public function testConstructorCreatesController(): void
    {
        $shell = new AmortizationAppShell();
        $controller = new AmortizationFrontController($shell, 'SA_AMORTIZATION_VIEW', '../..');
        $this->assertInstanceOf(AmortizationFrontController::class, $controller);
    }

    public function testGetSecurityAreaReturnsString(): void
    {
        $shell = new AmortizationAppShell();
        $controller = new AmortizationFrontController($shell, 'SA_AMORTIZATION_VIEW', '../..');
        $area = $controller->getSecurityArea();
        $this->assertIsString($area);
        $this->assertSame('SA_AMORTIZATION_VIEW', $area);
    }
}
