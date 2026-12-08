<?php
declare(strict_types=1);

namespace Tests\Unit;

use Ksfraser\FrontAccounting\Amortization\Controller\SuffixMapTabController;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: FR-AM-009-003 (suffix mapping alpha vs numeric)
 */
class SuffixMapTabControllerTest extends TestCase
{
    /** @var SuffixMapTabController */
    private $controller;

    protected function setUp(): void
    {
        $this->controller = new SuffixMapTabController();
    }

    public function testControllerHasExpectedMethods(): void
    {
        $this->assertTrue(method_exists($this->controller, 'getPkField'));
        $this->assertTrue(method_exists($this->controller, 'getFieldMetadata'));
        $this->assertTrue(method_exists($this->controller, 'listRows'));
        $this->assertTrue(method_exists($this->controller, 'countRows'));
        $this->assertTrue(method_exists($this->controller, 'findRecord'));
        $this->assertTrue(method_exists($this->controller, 'createRecord'));
        $this->assertTrue(method_exists($this->controller, 'updateRecord'));
        $this->assertTrue(method_exists($this->controller, 'deleteRecord'));
    }

    public function testGetPkFieldReturnsId(): void
    {
        $reflection = new \ReflectionMethod($this->controller, 'getPkField');
        $reflection->setAccessible(true);
        $this->assertSame('id', $reflection->invoke($this->controller));
    }

    public function testGetFieldMetadataReturnsExpectedFields(): void
    {
        $reflection = new \ReflectionMethod($this->controller, 'getFieldMetadata');
        $reflection->setAccessible(true);
        $metadata = $reflection->invoke($this->controller);
        $this->assertArrayHasKey('labelPlural', $metadata);
        $this->assertArrayHasKey('fields', $metadata);
        $fields = $metadata['fields'];
        $this->assertArrayHasKey('id', $fields);
        $this->assertArrayHasKey('account_type', $fields);
        $this->assertArrayHasKey('suffix_alpha', $fields);
        $this->assertArrayHasKey('suffix_numeric', $fields);
        $this->assertArrayHasKey('sort_order', $fields);
        $this->assertArrayHasKey('is_active', $fields);
    }
}
