<?php
declare(strict_types=1);

namespace Tests\Unit;

use Ksfraser\FrontAccounting\Amortization\Controller\BankAccountTabController;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: FR-AM-012 (bank account setup)
 */
class BankAccountTabControllerTest extends TestCase
{
    /** @var BankAccountTabController */
    private $controller;

    protected function setUp(): void
    {
        $this->controller = new BankAccountTabController();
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
        $this->assertSame('Bank Accounts', $metadata['labelPlural']);
        $this->assertArrayHasKey('fields', $metadata);
        $fields = $metadata['fields'];
        $this->assertArrayHasKey('id', $fields);
        $this->assertArrayHasKey('account_name', $fields);
        $this->assertArrayHasKey('gl_account', $fields);
        $this->assertArrayHasKey('account_number', $fields);
        $this->assertArrayHasKey('routing_number', $fields);
        $this->assertArrayHasKey('is_active', $fields);
    }
}
