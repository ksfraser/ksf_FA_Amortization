<?php
declare(strict_types=1);

namespace Tests\Unit;

use ksfraser\FrontAccounting\Amortization\Controller\SuffixMapTabController;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: FR-AM-009-003 (suffix mapping alpha vs numeric)
 */
class SuffixMapTabControllerTest extends TestCase
{
    public function testControllerHasExpectedMethods(): void
    {
        $controller = new SuffixMapTabController();
        $this->assertTrue(method_exists($controller, 'getPkField'));
        $this->assertTrue(method_exists($controller, 'getFieldMetadata'));
        $this->assertTrue(method_exists($controller, 'listRows'));
        $this->assertTrue(method_exists($controller, 'countRows'));
        $this->assertTrue(method_exists($controller, 'findRecord'));
        $this->assertTrue(method_exists($controller, 'createRecord'));
        $this->assertTrue(method_exists($controller, 'updateRecord'));
        $this->assertTrue(method_exists($controller, 'deleteRecord'));
    }
}
