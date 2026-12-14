<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\Service;

use ksfraser\FrontAccounting\Common\Gl\GlSubAccountDto;
use ksfraser\FrontAccounting\Common\Gl\GlSuffixMapDto;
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
 *   - GL sub-account configuration (delegated to ksf_FA_ManageGL via hooks)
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
        $this->service = new AmortizationService($loanRepo, $calculator, $this->glPoster, $this->journalService);
    }

    /**
     * Register a new loan, calculate its schedule, post GL entries,
     * and calculate sub-account GL codes for each role via
     * ksf_FA_ManageGL hooks.
     *
     * @param array $input loan input data
     * @return int new loan id
     */
    public function originateLoan(array $input): int
    {
        $accountType = $input['registeredAccountType'] ?? 'other';

        // Calculate sub-account codes for each GL role via hooks (delegated to
        // ksf_FA_ManageGL). Non-fatal if ManageGL is inactive.
        $subAccounts = [];
        foreach (['liability' => 'mainGlLiability', 'interest' => 'mainGlInterest', 'cash' => 'mainGlCash'] as $role => $inputKey) {
            $mainGl = $input[$inputKey] ?? null;
            if ($mainGl !== null && $mainGl !== '') {
                try {
                    $subAccount = $this->calculateSubAccount($mainGl, $input['personCode'] ?? '', $accountType);
                    $input['subAccount' . ucfirst($role)] = $subAccount->fullCode;
                    $subAccounts[$role] = $subAccount;
                } catch (\Exception $e) {
                    // ManageGL not active or sub-account calculation failed;
                    // leave sub_account fields blank.
                }
            }
        }

        $loanId = $this->service->originateLoan($input);

        return $loanId;
    }

    /**
     * Calculate (peek) the sub-account code for a main GL + person + account type
     * without persisting the instance counter. Delegates to
     * ksf_FA_ManageGL via the GLSUBACCOUNT_PEEK hook.
     *
     * @param string $mainGl
     * @param string $personCode
     * @param string $accountType
     * @return GlSubAccountDto
     */
    public function calculateSubAccount(string $mainGl, string $personCode, string $accountType): GlSubAccountDto
    {
        global $Hooks;
        if (!isset($Hooks['ksf_FA_ManageGL'])) {
            throw new \InvalidArgumentException('ksf_FA_ManageGL module is not active; cannot calculate sub-account code');
        }

        $data = [
            'main_gl' => $mainGl,
            'person_code' => $personCode,
            'account_type' => $accountType,
        ];
        hook_invoke('ksf_FA_ManageGL', 'GLSUBACCOUNT_PEEK', $data);

        if (!isset($data['success']) || !$data['success']) {
            throw new \InvalidArgumentException(
                isset($data['error']) ? $data['error'] : 'Failed to calculate sub-account code'
            );
        }

        return new GlSubAccountDto($data['result']);
    }

    /**
     * List all active suffix map entries, ordered by cradle-to-grave sort order.
     * Delegates to ksf_FA_ManageGL via the GLSUBACCOUNT_LIST_SUFFIX_MAP hook.
     *
     * @return GlSuffixMapDto[]
     */
    public function listSuffixMap(): array
    {
        global $Hooks;
        if (!isset($Hooks['ksf_FA_ManageGL'])) {
            return array();
        }

        $data = array();
        hook_invoke('ksf_FA_ManageGL', 'GLSUBACCOUNT_LIST_SUFFIX_MAP', $data);

        if (!isset($data['success']) || !$data['success']) {
            return array();
        }

        $result = array();
        foreach ($data['result'] as $entry) {
            $result[] = new GlSuffixMapDto($entry);
        }
        return $result;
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
     * Record a variable interest rate change effective on a date.
     * Recalculates the schedule and voids/reposts future journal entries.
     *
     * @param int    $loanId
     * @param string $effectiveDate YYYY-MM-DD
     * @param float  $interestRate Annual interest rate %
     * @param string $notes
     * @return void
     */
    public function recordRateChange(int $loanId, string $effectiveDate, float $interestRate, string $notes = ''): void
    {
        $this->service->recordRateChange($loanId, $effectiveDate, $interestRate, $notes);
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
