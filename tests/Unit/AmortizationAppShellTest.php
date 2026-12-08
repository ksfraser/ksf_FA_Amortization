<?php
declare(strict_types=1);

namespace Tests\Unit;

use Ksfraser\FrontAccounting\Amortization\App\AmortizationAppShell;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: FR-AM-001 (app shell)
 */
class AmortizationAppShellTest extends TestCase
{
    public function testConstructorCreatesShell(): void
    {
        $shell = new AmortizationAppShell();
        $this->assertInstanceOf(AmortizationAppShell::class, $shell);
    }

    public function testGetTabsReturnsArray(): void
    {
        $shell = new AmortizationAppShell();
        $tabs = $shell->getTabs();
        $this->assertIsArray($tabs);
    }

    public function testShellHasExpectedTabCount(): void
    {
        $shell = new AmortizationAppShell();
        $tabs = $shell->getTabs();
        $this->assertGreaterThanOrEqual(1, count($tabs));
    }
}
