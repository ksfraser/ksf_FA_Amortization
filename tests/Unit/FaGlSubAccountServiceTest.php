<?php
declare(strict_types=1);

namespace Tests\Unit;

use Ksfraser\FrontAccounting\Amortization\Service\FaGlSubAccountService;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: FR-AM-009-003 (suffix mapping alpha vs numeric)
 * @BABOK Related: FR-AM-010-001 (person code ordering oldest-to-youngest)
 */
class GlSubAccountServiceTest extends TestCase
{
    /** @var FaGlSubAccountService */
    private $service;

    protected function setUp(): void
    {
        global $db;
        // Stub FA functions
        if (!function_exists('db_query')) {
            $GLOBALS['FA_DB_QUERY_LOG'] = [];
            function db_query($sql, $error_msg = false) {
                $GLOBALS['FA_DB_QUERY_LOG'][] = $sql;
                return true;
            }
        }
        if (!function_exists('db_escape')) {
            function db_escape($value) {
                if (is_null($value)) return 'NULL';
                if (is_bool($value)) return $value ? '1' : '0';
                return "'" . addslashes((string)$value) . "'";
            }
        }
        if (!function_exists('db_fetch_assoc')) {
            function db_fetch_assoc($result) {
                $rows = $GLOBALS['FA_DB_FETCH_ROWS'] ?? [];
                $idx = &$GLOBALS['FA_DB_FETCH_IDX'];
                if ($idx < count($rows)) {
                    return $rows[$idx++];
                }
                return false;
            }
        }
        if (!function_exists('db_insert_id')) {
            function db_insert_id($db, $table) {
                return 1;
            }
        }
        if (!function_exists('get_pref')) {
            function get_pref($name, $default = false) {
                $prefs = [
                    'ksf_amortization_allow_alpha' => false,
                ];
                return $prefs[$name] ?? $default;
            }
        }

        $this->service = new FaGlSubAccountService('0_');
    }

    public function testCalculateReturnsGlSubAccountDto(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [
            ['id' => 1, 'account_type' => 'RRSP', 'suffix_alpha' => 'RRSP',
             'suffix_numeric' => 2, 'sort_order' => 20, 'is_active' => 1],
        ];
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;

        $result = $this->service->calculate('1234', '1', 'RRSP');

        $this->assertInstanceOf(\ksfraser\FrontAccounting\Common\Gl\GlSubAccountDto::class, $result);
        $this->assertSame('1234', $result->mainGl);
        $this->assertSame('1', $result->personCode);
        $this->assertSame('RRSP', $result->accountType);
        $this->assertSame('2', $result->suffix);
        $this->assertSame(1, $result->instance);
        $this->assertSame('1234.1.2.1', $result->fullCode);
    }

    public function testCalculateUsesAlphaSuffixWhenAllowed(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [
            ['id' => 1, 'account_type' => 'RRSP', 'suffix_alpha' => 'RRSP',
             'suffix_numeric' => 2, 'sort_order' => 20, 'is_active' => 1],
        ];
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;

        $service = new FaGlSubAccountService('0_');
        // Force allowAlpha
        $ref = new \ReflectionProperty($service, 'allowAlpha');
        $ref->setAccessible(true);
        $ref->setValue($service, true);

        $result = $service->calculate('1234', '1', 'RRSP');
        $this->assertSame('RRSP', $result->suffix);
        $this->assertSame('1234.1.RRSP.1', $result->fullCode);
    }

    public function testCalculateUsesNumericSuffixWhenAlphaNotAllowed(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [
            ['id' => 1, 'account_type' => 'RRSP', 'suffix_alpha' => 'RRSP',
             'suffix_numeric' => 2, 'sort_order' => 20, 'is_active' => 1],
        ];
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;

        $service = new FaGlSubAccountService('0_');
        $ref = new \ReflectionProperty($service, 'allowAlpha');
        $ref->setAccessible(true);
        $ref->setValue($service, false);

        $result = $service->calculate('1234', '1', 'RRSP');
        $this->assertSame('2', $result->suffix);
        $this->assertSame('1234.1.2.1', $result->fullCode);
    }

    public function testCalculateNoMappingThrowsException(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [];
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;

        $this->expectException(\InvalidArgumentException::class);
        $this->service->calculate('1234', '1', 'UNKNOWN');
    }

    public function testListSuffixMapReturnsArray(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [
            ['id' => 1, 'account_type' => 'RRSP', 'suffix_alpha' => 'RRSP',
             'suffix_numeric' => 2, 'sort_order' => 20, 'is_active' => 1],
            ['id' => 2, 'account_type' => 'RESP', 'suffix_alpha' => 'RESP',
             'suffix_numeric' => 1, 'sort_order' => 10, 'is_active' => 1],
        ];
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;

        $result = $this->service->listSuffixMap();
        $this->assertIsArray($result);
        $this->assertCount(2, $result);
        $this->assertSame('RRSP', $result[0]->accountType);
        $this->assertSame('RESP', $result[1]->accountType);
    }

    public function testPeekReturnsGlSubAccountDto(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [
            ['id' => 1, 'account_type' => 'RRSP', 'suffix_alpha' => 'RRSP',
             'suffix_numeric' => 2, 'sort_order' => 20, 'is_active' => 1],
        ];
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;

        $result = $this->service->peek('1234', '1', 'RRSP');
        $this->assertInstanceOf(\ksfraser\FrontAccounting\Common\Gl\GlSubAccountDto::class, $result);
        $this->assertSame('1234', $result->mainGl);
        $this->assertSame('1', $result->personCode);
    }
}
