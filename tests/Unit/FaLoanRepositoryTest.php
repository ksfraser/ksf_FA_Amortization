<?php
declare(strict_types=1);

namespace Tests\Unit;

use Ksfraser\FrontAccounting\Amortization\Repository\FaLoanRepository;
use Ksfraser\Amortization\Dto\LoanDto;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-AM-002-001-001
 */
class FaLoanRepositoryTest extends TestCase
{
    /** @var FaLoanRepository */
    private $repo;

    protected function setUp(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = array();
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;
        $this->repo = new FaLoanRepository('0_');
    }

    public function testInsertReturnsInsertId(): void
    {
        $loan = new LoanDto(array(
            'borrowerName'   => 'Test Borrower',
            'borrowerType'   => 'customer',
            'startDate'      => '2026-01-01',
            'interestRate'   => 5.0,
            'principal'      => 10000.0,
            'termYears'      => 1,
            'paymentsPerYear'=> 12,
            'numberOfPayments'=> 12,
            'regularPayment' => 856.07,
        ));
        $id = $this->repo->insert($loan);
        $this->assertSame(1, $id);
        $queries = $GLOBALS['FA_DB_QUERY_LOG'];
        $this->assertStringContainsString('0_ksf_amortization_loans', implode(' ', $queries));
        $this->assertStringContainsString("'Test Borrower'", implode(' ', $queries));
    }

    public function testInsertNullContractedPaymentUsesSQLNull(): void
    {
        $loan = new LoanDto(array(
            'borrowerName'   => 'B',
            'startDate'      => '2026-01-01',
            'interestRate'   => 5.0,
            'principal'      => 1000.0,
            'termYears'      => 1,
            'paymentsPerYear'=> 12,
            'numberOfPayments'=> 12,
            'regularPayment' => 85.00,
            'contractedPayment'=> null,
        ));
        $this->repo->insert($loan);
        $queries = $GLOBALS['FA_DB_QUERY_LOG'];
        $this->assertStringContainsString('NULL', implode(' ', $queries));
    }

    public function testFindByIdReturnsDto(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = array(array(
            'id'                => 42,
            'borrower_name'     => 'John Doe',
            'borrower_type'     => 'customer',
            'start_date'        => '2026-01-01',
            'interest_rate'     => '5.00',
            'principal'         => '10000.00',
            'term_years'        => 1,
            'payments_per_year' => 12,
            'number_of_payments'=> 12,
            'contracted_payment'=> null,
            'regular_payment'   => '856.07',
            'status'            => 'active',
            'created_at'        => '2026-01-01 00:00:00',
        ));
        $loan = $this->repo->findById(42);
        $this->assertSame(42, $loan->id);
        $this->assertSame('John Doe', $loan->borrowerName);
        $this->assertSame('customer', $loan->borrowerType);
        $this->assertSame(10000.0, $loan->principal);
        $this->assertNull($loan->contractedPayment);
    }

    public function testFindByIdNotFoundThrows(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = array();
        $this->expectException(\Ksfraser\Amortization\Exception\LoanNotFoundException::class);
        $this->repo->findById(999);
    }

    public function testFindAllReturnsList(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = array(
            array(
                'id' => 1, 'borrower_name' => 'A', 'borrower_type' => 'customer',
                'start_date' => '2026-01-01', 'interest_rate' => '5.00',
                'principal' => '1000.00', 'term_years' => 1, 'payments_per_year' => 12,
                'number_of_payments' => 12, 'contracted_payment' => null,
                'regular_payment' => '85.00', 'status' => 'active', 'created_at' => '2026-01-01 00:00:00',
            ),
            array(
                'id' => 2, 'borrower_name' => 'B', 'borrower_type' => 'supplier',
                'start_date' => '2026-02-01', 'interest_rate' => '6.00',
                'principal' => '2000.00', 'term_years' => 2, 'payments_per_year' => 12,
                'number_of_payments' => 24, 'contracted_payment' => null,
                'regular_payment' => '90.00', 'status' => 'active', 'created_at' => '2026-02-01 00:00:00',
            ),
        );
        $loans = $this->repo->findAll();
        $this->assertCount(2, $loans);
        $this->assertSame('A', $loans[0]->borrowerName);
        $this->assertSame('B', $loans[1]->borrowerName);
    }
}
