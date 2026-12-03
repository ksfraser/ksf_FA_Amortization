<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\Service;

use Ksfraser\Amortization\Dto\LoanDto;
use Ksfraser\Amortization\Dto\ScheduleEntryDto;
use Ksfraser\Amortization\Service\GlPosterInterface;
use Ksfraser\Amortization\Service\AmortizationService;
use Ksfraser\FrontAccounting\Amortization\Repository\FaLoanRepository;

/**
 * AmortizationManager — FA-side service that wires the standalone
 * AmortizationService to FA's database and GL layer.
 *
 * Instantiates the standalone service with a FaLoanRepository and an internal
 * GlPoster, so callers get one entry point for originate/get/list.
 *
 * PHP 7.3 compatible.
 *
 * @since 1.0.0
 * @BABOK Related: FR-AM-001 (loan register)
 * @BABOK Related: FR-AM-003 (GL journal entries)
 */
class AmortizationManager
{
    /** @var AmortizationService */
    private $service;

    /**
     * @param string $tablePrefix company table prefix (TB_PREF)
     */
    public function __construct(string $tablePrefix = '')
    {
        $loanRepo = new FaLoanRepository($tablePrefix);
        $calculator = new \Ksfraser\Amortization\Calculator\ScheduleCalculator();
        $glPoster = new GlPoster();
        $this->service = new AmortizationService($loanRepo, $calculator, $glPoster);
    }

    /**
     * Register a new loan, calculate its schedule, post GL entries.
     *
     * @param array $input loan input data
     * @return int new loan id
     */
    public function originateLoan(array $input): int
    {
        return $this->service->originateLoan($input);
    }

    /**
     * Fetch a loan with its schedule.
     *
     * @return array ['loan' => LoanDto, 'schedule' => ScheduleEntryDto[]]
     */
    public function getLoanWithSchedule(int $id): array
    {
        return $this->service->getLoanWithSchedule($id);
    }

    /**
     * List all loans.
     *
     * @return \Ksfraser\Amortization\Dto\LoanDto[]
     */
    public function listLoans(array $filters = []): array
    {
        return $this->service->listLoans($filters);
    }
}

/**
 * FA-side GL poster: posts amortization journal entries via FA's GL API
 * (gl_add / insert_gl_trans / add_gl_trans pattern).
 *
 * @since 1.0.0
 */
class GlPoster implements \Ksfraser\Amortization\Service\GlPosterInterface
{
    /** @var array GL account codes keyed by role */
    private $accounts = array(
        'loan_liability' => '',
        'interest_expense' => '',
        'cash_bank' => '',
    );

    public function __construct(array $accounts = array())
    {
        $this->accounts = array_merge($this->accounts, $accounts);
    }

    public function setAccounts(array $accounts): void
    {
        $this->accounts = array_merge($this->accounts, $accounts);
    }

    public function postLoanOrigination(int $loanId, LoanDto $loan, array $schedule): void
    {
        // Origination: debit cash/bank, credit loan liability (full principal).
        $this->postEntry($loanId, $loan->startDate, 'Loan origination #' . $loanId,
            array(
                array('account' => $this->accounts['cash_bank'],      'amount' => $loan->principal, 'type' => 'debit'),
                array('account' => $this->accounts['loan_liability'], 'amount' => $loan->principal, 'type' => 'credit'),
            ));
    }

    public function postPayment(int $loanId, ScheduleEntryDto $entry, LoanDto $loan): void
    {
        // Each payment: debit loan liability (principal), debit interest expense,
        // credit cash/bank (full payment).
        $this->postEntry($loanId, $entry->paymentDate, 'Payment #' . $entry->paymentNumber . ' loan #' . $loanId,
            array(
                array('account' => $this->accounts['loan_liability'],  'amount' => $entry->principalPayment, 'type' => 'debit'),
                array('account' => $this->accounts['interest_expense'], 'amount' => $entry->interestPayment, 'type' => 'debit'),
                array('account' => $this->accounts['cash_bank'],       'amount' => $entry->paymentAmount,    'type' => 'credit'),
            ));
    }

    private function postEntry(int $loanId, string $date, string $reference, array $lines): void
    {
        // FA GL posting. Uses native FA GL functions where available:
        //   insert_gl_trans($trans_type, $trans_no, $date, $reference, $dimension_id, $dimension2_id, $amount, $memo_)
        //   add_gl_trans($trans_no, $type, $date, $account, $memo_, $amount, $dimension_id, $dimension2_id, $person_type_id, $person_id)
        //
        // These are wrapped with function_exists guards so the module degrades
        // gracefully when GL functions are not yet loaded.
        $transType = defined('ST_JOURNAL') ? ST_JOURNAL : 20;
        $transNo = $loanId;

        foreach ($lines as $line) {
            $amount = $line['type'] === 'credit' ? -abs((float)$line['amount']) : abs((float)$line['amount']);
            if (function_exists('add_gl_trans')) {
                add_gl_trans($transNo, $transType, $date, $line['account'], $reference, $amount, 0, 0, 0, 0);
            }
        }

        \ksf_log(array(
            'module'   => 'ksf_FA_Amortization',
            'level'    => 'info',
            'message'  => 'Posted GL entry for loan #' . $loanId . ': ' . $reference,
            'context'  => array('loan_id' => $loanId, 'reference' => $reference),
        ));
    }
}
