<?php
declare(strict_types=1);

namespace Tests\Unit;

use ksfraser\FrontAccounting\Common\Gl\GlSuffixMapDto;
use Ksfraser\FrontAccounting\Amortization\Service\AmortizationManager;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: FR-AM-001 (loan register)
 */
class AmortizationManagerTest extends TestCase
{
    public function testCalculateSubAccountDelegates(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [
            ['id' => 1, 'account_type' => 'RRSP', 'suffix_alpha' => 'RRSP',
             'suffix_numeric' => 2, 'sort_order' => 20, 'is_active' => 1],
        ];
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;

        $manager = new AmortizationManager('0_');
        $result = $manager->calculateSubAccount('1234', '1', 'RRSP');

        $this->assertSame('1234.1.2.1', $result->fullCode);
        $this->assertSame('2', $result->suffix);
        $this->assertSame(1, $result->instance);
    }

    public function testListSuffixMapDelegates(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [
            ['id' => 1, 'account_type' => 'RRSP', 'suffix_alpha' => 'RRSP',
             'suffix_numeric' => 2, 'sort_order' => 20, 'is_active' => 1],
            ['id' => 2, 'account_type' => 'RESP', 'suffix_alpha' => 'RESP',
             'suffix_numeric' => 1, 'sort_order' => 10, 'is_active' => 1],
        ];
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;

        $manager = new AmortizationManager('0_');
        $result = $manager->listSuffixMap();

        $this->assertCount(2, $result);
        $this->assertSame('RRSP', $result[0]->accountType);
        $this->assertSame('RESP', $result[1]->accountType);
    }
}
