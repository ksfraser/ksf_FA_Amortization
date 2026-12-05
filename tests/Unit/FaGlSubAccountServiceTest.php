<?php
declare(strict_types=1);

namespace Tests\Unit;

use ksfraser\FrontAccounting\Amortization\Service\FaGlSubAccountService;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: FR-AM-009-003 (suffix mapping alpha vs numeric)
 */
class FaGlSubAccountServiceTest extends TestCase
{
    /** @var FaGlSubAccountService */
    private $service;

    protected function setUp(): void
    {
        $GLOBALS['FA_DB_QUERY_LOG'] = [];
        $GLOBALS['FA_DB_FETCH_ROWS'] = [];
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;
        $this->service = new FaGlSubAccountService('0_');
    }

    public function testListSuffixMap(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [
            [
                'id' => 1, 'account_type' => 'RRSP', 'suffix_alpha' => 'RRSP',
                'suffix_numeric' => 2, 'sort_order' => 20, 'is_active' => 1,
            ],
            [
                'id' => 2, 'account_type' => 'RESP', 'suffix_alpha' => 'RESP',
                'suffix_numeric' => 1, 'sort_order' => 10, 'is_active' => 1,
            ],
        ];
        $map = $this->service->listSuffixMap();
        $this->assertCount(2, $map);
        // db_fetch_assoc returns rows in array order (SQL ORDER BY not applied by stub)
        $this->assertSame('RRSP', $map[0]->accountType);
        $this->assertSame(20, $map[0]->sortOrder);
        $this->assertSame('RESP', $map[1]->accountType);
        $this->assertSame(10, $map[1]->sortOrder);
    }

    public function testCalculateUsesNumericSuffixWhenAlphaDisabled(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [
            ['id' => 1, 'account_type' => 'RRSP', 'suffix_alpha' => 'RRSP',
             'suffix_numeric' => 2, 'sort_order' => 20, 'is_active' => 1],
        ];
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;
        $result = $this->service->calculate('1234', '1', 'RRSP');
        $this->assertSame('2', $result->suffix);
        $this->assertSame('1234.1.2.1', $result->fullCode);
        $this->assertSame(1, $result->instance);
    }

    public function testCalculateUsesAlphaSuffixWhenAlphaEnabled(): void
    {
        // Re-create service with alpha allowed
        $service = new FaGlSubAccountService('0_');
        // Force allowAlpha via reflection
        $ref = new \ReflectionProperty($service, 'allowAlpha');
        $ref->setAccessible(true);
        $ref->setValue($service, true);

        $GLOBALS['FA_DB_FETCH_ROWS'] = [
            ['id' => 1, 'account_type' => 'RRSP', 'suffix_alpha' => 'RRSP',
             'suffix_numeric' => 2, 'sort_order' => 20, 'is_active' => 1],
        ];
        $result = $service->calculate('1234', '1', 'RRSP');
        $this->assertSame('RRSP', $result->suffix);
        $this->assertSame('1234.1.RRSP.1', $result->fullCode);
    }

    public function testCalculateNoMappingThrows(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [];
        $this->expectException(\InvalidArgumentException::class);
        $this->service->calculate('1234', '1', 'UNKNOWN');
    }
}
