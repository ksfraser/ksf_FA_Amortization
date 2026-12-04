<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\Service;

use Ksfraser\Amortization\Dto\JournalEntryDto;
use Ksfraser\Amortization\Dto\LoanDto;
use Ksfraser\Amortization\Dto\RecurrentJournalTemplateDto;
use Ksfraser\Amortization\Dto\ScheduleEntryDto;
use Ksfraser\Amortization\Service\AmortizationService;
use Ksfraser\Amortization\Service\GlPosterInterface;
use Ksfraser\Amortization\Service\JournalPosterInterface;
use Ksfraser\Amortization\Service\RecurrentJournalService;
use Ksfraser\FrontAccounting\Amortization\Repository\FaLoanRepository;

/**
 * AmortizationManager — FA-side service that wires the standalone
 * AmortizationService to FA's database and GL layer.
 *
 * Provides:
 *   - originate / get / list loans
 *   - record loan events (extra / skip / double / lump-sum) with schedule
 *     recalculation and void-and-repost of future journal entries
 *   - recurrent journal entry generation and posting
 *   - GL account role configuration
 *
 * PHP 7.3 compatible.
 *
 * @since 1.0.0
 * @BABOK Related: FR-AM-001 (loan register)
 * @BABOK Related: FR-AM-002 (schedule calculation)
 * @BABOK Related: FR-AM-003 (recurrent GL journal entries)
 * @BABOK Related: FR-AM-004 (void and re-post on schedule change)
 * @BABOK Related: FR-AM-005 (loan events: extra / skip / double / lump sum)
 * @BABOK Related: FR-AM-009 (calculated sub-account GL codes)
 */
class AmortizationManager
{
    /** @var AmortizationService */
    private $service;
    /** @var RecurrentJournalService */
    private $journalService;
    /** @var GlPoster */
    private $glPoster;
    /** @var FaGlSubAccountService */
    private $subAccountService;

    /**
     * @param string $tablePrefix company table prefix (TB_PREF)
     * @param array  $glAccounts  { loan_liability, interest_expense, cash_bank }
     */
    public function __construct(string $tablePrefix = '', array $glAccounts = array())
    {
        $loanRepo = new FaLoanRepository($tablePrefix);
        $calculator = new \Ksfraser\Amortization\Calculator\ScheduleCalculator();
        $this->glPoster = new GlPoster($glAccounts);
        $this->journalService = new RecurrentJournalService($loanRepo, $this->glPoster);
        $this->subAccountService = new FaGlSubAccountService($tablePrefix);
        $this->service = new AmortizationService($loanRepo, $calculator, $this->glPoster, $this->journalService);
    }

    /**
     * Register a new loan, calculate its schedule, post GL entries,
     * and calculate sub-account GL codes for each role.
     *
     * @param array $input loan input data
     * @return int new loan id
     */
    public function originateLoan(array $input): int
    {
        $accountType = $input['registeredAccountType'] ?? 'other';

        // Calculate sub-account codes for each GL role before persisting.
        $subAccounts = [];
        foreach (['liability' => 'mainGlLiability', 'interest' => 'mainGlInterest', 'cash' => 'mainGlCash'] as $role => $inputKey) {
            $mainGl = $input[$inputKey] ?? null;
            if ($mainGl !== null && $mainGl !== '') {
                $subAccount = $this->subAccountService->calculate($mainGl, $accountType);
                $input['subAccount' . ucfirst($role)] = $subAccount->fullCode;
                $subAccounts[$role] = $subAccount;
            }
        }

        $loanId = $this->service->originateLoan($input);

        return $loanId;
    }

    /**
     * Calculate (peek) the sub-account code for a main GL + account type
     * without persisting the instance counter.
     *
     * @param string $mainGl
     * @param string $accountType
     * @return \Ksfraser\Amortization\Dto\GlSubAccountDto
     */
    public function calculateSubAccount(string $mainGl, string $accountType): \Ksfraser\Amortization\Dto\GlSubAccountDto
    {
        return $this->subAccountService->peek($mainGl, $accountType);
    }

    /**
     * List all active suffix map entries, ordered by cradle-to-grave sort order.
     *
     * @return \Ksfraser\Amortization\Dto\GlSuffixMapDto[]
     */
    public function listSuffixMap(): array
    {
        return $this->subAccountService->listSuffixMap();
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

    /**
     * Record an extra (principal-only) payment.
     * Recalculates the schedule and voids/reposts future journal entries.
     *
     * @param int    $loanId
     * @param string $eventDate YYYY-MM-DD
     * @param float  $amount
     * @param string $notes
     * @return void
     */
    public function recordExtraPayment(int $loanId, string $eventDate, float $amount, string $notes = ''): void
    {
        $this->service->recordExtraPayment($loanId, $eventDate, $amount, $notes);
    }

    /**
     * Record a skipped (deferred) payment.
     *
     * @param int    $loanId
     * @param string $eventDate YYYY-MM-DD
     * @param float  $amount
     * @param string $notes
     * @return void
     */
    public function recordSkipPayment(int $loanId, string $eventDate, float $amount, string $notes = ''): void
    {
        $this->service->recordSkipPayment($loanId, $eventDate, $amount, $notes);
    }

    /**
     * Record a double payment (one regular payment early).
     *
     * @param int    $loanId
     * @param string $eventDate YYYY-MM-DD
     * @param string $notes
     * @return void
     */
    public function recordDoublePayment(int $loanId, string $eventDate, string $notes = ''): void
    {
        $this->service->recordDoublePayment($loanId, $eventDate, $notes);
    }

    /**
     * Record an annual lump-sum payment.
     *
     * @param int    $loanId
     * @param string $eventDate YYYY-MM-DD
     * @param float  $amount
     * @param string $notes
     * @return void
     */
    public function recordLumpSumPayment(int $loanId, string $eventDate, float $amount, string $notes = ''): void
    {
        $this->service->recordLumpSumPayment($loanId, $eventDate, $amount, $notes);
    }

    /**
     * Generate the recurrent journal entries for a loan (one per schedule row).
     *
     * @param RecurrentJournalTemplateDto $template
     * @return \Ksfraser\Amortization\Dto\JournalEntryDto[]
     */
    public function generateJournalEntries(int $loanId, RecurrentJournalTemplateDto $template): array
    {
        return $this->journalService->generateEntries($loanId, $template);
    }

    /**
     * Post all recurrent journal entries for a loan to the GL.
     *
     * @param RecurrentJournalTemplateDto $template
     * @return int number of entries posted
     */
    public function postJournalEntries(int $loanId, RecurrentJournalTemplateDto $template): int
    {
        return $this->journalService->postEntries($loanId, $template);
    }

    /**
     * Void future unposted entries and repost from the recalculated schedule.
     *
     * @param RecurrentJournalTemplateDto $template
     * @param string $fromDate YYYY-MM-DD
     * @return int number of regenerated entries posted
     */
    public function voidAndRepostFuture(int $loanId, RecurrentJournalTemplateDto $template, string $fromDate): int
    {
        return $this->journalService->voidAndRepostFuture($loanId, $template, $fromDate);
    }

    /**
     * Configure GL account roles.
     *
     * @param array $accounts
     * @return void
     */
    public function setGlAccounts(array $accounts): void
    {
        $this->glPoster->setAccounts($accounts);
    }

    /**
     * Recalculate sub-account GL codes for a loan after its person code has
     * changed (e.g., household remap).
     *
     * Uses the void-and-repost pattern: future unposted journal entries are
     * reversed and regenerated under the new sub-account codes.
     *
     * @param int $loanId
     * @return array ['loan' => LoanDto, 'subAccounts' => GlSubAccountDto[]]
     * @throws \Ksfraser\Amortization\Exception\LoanNotFoundException
     * @throws \RuntimeException
     */
    public function recalculateSubAccountsForLoan(int $loanId): array
    {
        $result = $this->getLoanWithSchedule($loanId);
        $loan = $result['loan'];
        $schedule = $result['schedule'];

        $accountType = $loan->registeredAccountType;
        $personCode = $loan->personCode;

        $subAccounts = [];
        foreach (['liability' => 'mainGlLiability', 'interest' => 'mainGlInterest', 'cash' => 'mainGlCash'] as $role => $field) {
            $mainGl = $loan->{$field} ?? null;
            if ($mainGl === null || $mainGl === '') {
                continue;
            }
            // Recalculate (allocate a fresh instance) under the new person code.
            $subAccount = $this->subAccountService->calculate($mainGl, $personCode, $accountType);
            $subAccounts[$role] = $subAccount;

            // Update the loan record with the new sub-account codes.
            $loan->{$field . 'Sub'} = $subAccount->fullCode;
        }

        // Persist updated sub-account codes on the loan.
        $this->service->getLoanRepository()->update($loan);

        // Void-and-repost future journal entries under the new sub-account codes.
        $template = new \Ksfraser\Amortization\Dto\RecurrentJournalTemplateDto([
            'loanId'                => $loanId,
            'loanLiabilityAccount'  => $loan->subAccountLiability ?? '',
            'interestExpenseAccount'=> $loan->subAccountInterest ?? '',
            'cashBankAccount'       => $loan->subAccountCash ?? '',
            'startDate'             => $loan->startDate,
            'status'                => 'active',
        ]);

        $posted = 0;
        if ($loan->personId !== null) {
            // Find the date of the first unposted schedule row to void from.
            $futureRows = array_filter($schedule, function ($row) {
                return !$row->postedToGl;
            });
            if (!empty($futureRows)) {
                usort($futureRows, function ($a, $b) {
                    return $a->paymentDate <=> $b->paymentDate;
                });
                $fromDate = $futureRows[0]->paymentDate;
                $posted = $this->journalService->voidAndRepostFuture($loanId, $template, $fromDate);
            }
        }

        return [
            'loan'        => $loan,
            'subAccounts' => $subAccounts,
            'reposted'    => $posted,
        ];
    }

    /**
     * Remap person codes for a household based on age (oldest = 1, youngest = N).
     *
     * Updates all persons in the household, then updates all loans referencing
     * those persons with the new person code. Callers should then recalculate
     * sub-account codes and void-and-repost journal entries for affected loans.
     *
     * @param string $householdId
     * @return array mapping person_id -> new person_code
     * @throws \RuntimeException
     */
    public function remapHouseholdPersonCodes(string $householdId): array
    {
        $mapping = $this->subAccountService->recalculatePersonCodes($householdId);

        // Update all loans that reference remapped persons.
        global $db;
        foreach ($mapping as $personId => $newCode) {
            $loans = $this->service->getLoanRepository()->findLoansByPersonId((int)$personId);
            foreach ($loans as $loan) {
                $loan->personCode = $newCode;
                $this->service->getLoanRepository()->update($loan);
            }
        }

        return $mapping;
    }
}

/**
 * FA-side GL poster: posts amortization journal entries via FA's GL API
 * (add_gl_trans pattern).
 *
 * Implements both GlPosterInterface (origination) and JournalPosterInterface
 * (recurrent entries + reversing entries).
 *
 * @since 1.0.0
 */
class GlPoster implements \Ksfraser\Amortization\Service\GlPosterInterface, \Ksfraser\Amortization\Service\JournalPosterInterface
{
    /** @var array GL account codes keyed by role */
    private $accounts = array(
        'loan_liability'  => '',
        'interest_expense'=> '',
        'cash_bank'       => '',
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

    /**
     * Post a single recurrent journal entry (one schedule row).
     *
     * @param int $loanId
     * @param JournalEntryDto $entry
     * @return void
     */
    public function postJournalEntry(int $loanId, JournalEntryDto $entry): void
    {
        $this->postEntry($loanId, $entry->postingDate, $entry->reference,
            $this->linesToArray($entry->lines));
    }

    /**
     * Post a reversing entry for an already-posted schedule row.
     *
     * Reverses Dr/Cr of the original entry.
     *
     * @param int $loanId
     * @param ScheduleEntryDto $row
     * @param string $reversalDate
     * @return void
     */
    public function postReversingEntry(int $loanId, ScheduleEntryDto $row, string $reversalDate): void
    {
        $reference = sprintf('Reversal — Loan #%d Payment #%d', $loanId, (int)$row->paymentNumber);
        $lines = array(
            array('account' => $this->accounts['loan_liability'],  'amount' => $row->principalPayment, 'type' => 'credit'),
            array('account' => $this->accounts['interest_expense'], 'amount' => $row->interestPayment, 'type' => 'credit'),
            array('account' => $this->accounts['cash_bank'],       'amount' => $row->paymentAmount,    'type' => 'debit'),
        );
        $this->postEntry($loanId, $reversalDate, $reference, $lines);
    }

    /**
     * Post an entry (shared internal helper).
     *
     * @param int    $loanId
     * @param string $date
     * @param string $reference
     * @param array  $lines [{account, type, amount}]
     * @return void
     */
    private function postEntry(int $loanId, string $date, string $reference, array $lines): void
    {
        $transType = defined('ST_JOURNAL') ? ST_JOURNAL : 20;
        $transNo = $loanId;

        foreach ($lines as $line) {
            $amount = (isset($line['type']) && $line['type'] === 'credit')
                ? -abs((float)$line['amount'])
                : abs((float)$line['amount']);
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

    /**
     * Convert JournalEntryLineDto[] to plain arrays for postEntry.
     *
     * @param array $lines
     * @return array
     */
    private function linesToArray(array $lines): array
    {
        $out = array();
        foreach ($lines as $line) {
            $out[] = array(
                'account' => $line->account,
                'type'    => $line->type,
                'amount'  => $line->amount,
                'memo'    => $line->memo,
            );
        }
        return $out;
    }
}
