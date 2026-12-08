<?php
declare(strict_types=1);

namespace Tests\Unit;

use Ksfraser\FrontAccounting\Amortization\Controller\LoansTabController;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: FR-AM-001-001 (register loan)
 * @BABOK Related: FR-AM-001-002 (view loan register)
 */
class LoansTabControllerTest extends TestCase
{
    /** @var LoansTabController */
    private $controller;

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
        if (!function_exists('db_insert_id')) {
            function db_insert_id($db, $table) {
                return 1;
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

        $this->controller = new LoansTabController();
    }

    public function testControllerExists(): void
    {
        $this->assertInstanceOf(LoansTabController::class, $this->controller);
    }

    public function testGetPkFieldViaReflection(): void
    {
        $reflection = new \ReflectionMethod($this->controller, 'getPkField');
        $reflection->setAccessible(true);
        $this->assertSame('id', $reflection->invoke($this->controller));
    }

    public function testGetFieldMetadataViaReflection(): void
    {
        $reflection = new \ReflectionMethod($this->controller, 'getFieldMetadata');
        $reflection->setAccessible(true);
        $metadata = $reflection->invoke($this->controller);
        $this->assertArrayHasKey('labelPlural', $metadata);
        $this->assertSame('Loans', $metadata['labelPlural']);
        $this->assertArrayHasKey('fields', $metadata);
        $fields = $metadata['fields'];
        $this->assertArrayHasKey('id', $fields);
        $this->assertArrayHasKey('borrower_name', $fields);
        $this->assertArrayHasKey('borrower_type', $fields);
        $this->assertArrayHasKey('start_date', $fields);
        $this->assertArrayHasKey('principal', $fields);
        $this->assertArrayHasKey('status', $fields);
    }
}
