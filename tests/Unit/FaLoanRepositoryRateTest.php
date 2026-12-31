<?php
declare(strict_types=1);

namespace Tests\Unit;

use Ksfraser\Amortization\Dto\LoanRateDto;
use Ksfraser\FrontAccounting\Amortization\Repository\FaLoanRepository;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: FR-AM-011 (variable interest rates)
 */
class FaLoanRepositoryRateTest extends TestCase
{
    /** @var FaLoanRepository */
    private $repo;

    protected function setUp(): void
    {
        $GLOBALS['FA_DB_QUERY_LOG'] = [];
        $GLOBALS['FA_DB_FETCH_ROWS'] = [];
        $GLOBALS['FA_DB_FETCH_IDX'] = 0;
        $this->repo = new FaLoanRepository('0_');
    }

    public function testInsertLoanRate(): void
    {
        $rate = new LoanRateDto([
            'loanId' => 42, 'effectiveDate' => '2026-07-01',
            'interestRate' => 7.50, 'rateType' => 'variable', 'notes' => 'Rate adj',
        ]);
        $id = $this->repo->insertLoanRate(42, $rate);
        $this->assertSame(1, $id);
        $queries = $GLOBALS['FA_DB_QUERY_LOG'];
        $this->assertStringContainsString('0_ksf_amortization_loan_rates', $queries[0]);
    }

    public function testGetLoanRates(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [
            [
                'id' => 1, 'loan_id' => 42, 'effective_date' => '2026-07-01',
                'interest_rate' => '7.50', 'rate_type' => 'variable', 'notes' => 'Rate adj',
            ],
        ];
        $rates = $this->repo->getLoanRates(42);
        $this->assertCount(1, $rates);
        $this->assertSame('2026-07-01', $rates[0]['effective_date']);
        $this->assertSame(7.50, $rates[0]['interest_rate']);
    }

    public function testGetLoanRatesEmpty(): void
    {
        $GLOBALS['FA_DB_FETCH_ROWS'] = [];
        $rates = $this->repo->getLoanRates(999);
        $this->assertSame([], $rates);
    }
}
