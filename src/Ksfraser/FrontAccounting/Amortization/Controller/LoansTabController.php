<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\Controller;

use Ksfraser\FrontAccounting\Common\App\AbstractTabController;
use Ksfraser\FrontAccounting\Amortization\Service\AmortizationManager;
use Ksfraser\Amortization\Dto\LoanDto;
use Ksfraser\Amortization\Dto\ScheduleEntryDto;
use Ksfraser\HTML\HtmlHelper;

/**
 * LoansTabController — CRUD tab for the loan register.
 *
 * Summary table above (paged, Edit/Delete row actions), entry form below
 * (blank = add, pre-loaded = update). On create, the amortization schedule is
 * calculated and GL entries posted via AmortizationManager.
 *
 * @package ksf_FA_Amortization
 * @since   1.0.0
 *
 * @BABOK Related: FR-AM-001-001 (register loan)
 * @BABOK Related: FR-AM-001-002 (view loan register)
 * @BABOK Related: FR-AM-003 (GL journal entries)
 */
class LoansTabController extends AbstractTabController
{
    /** @var AmortizationManager */
    private $manager;

    /** @var array LoanDto[] indexed by id */
    private $loansCache = [];

    public function __construct($context = null, array $options = [])
    {
        parent::__construct($context, $options);
        global $db;
        $this->manager = new AmortizationManager(TB_PREF);
    }

    protected function getPkField(): string
    {
        return 'id';
    }

    protected function getFieldMetadata(): array
    {
        return [
            'labelPlural' => 'Loans',
            'fields' => [
                'id'                   => ['label' => 'Loan #',        'showInTable' => true,  'showInForm' => false],
                'borrower_name'        => ['label' => 'Borrower Name', 'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'borrower_type'        => ['label' => 'Borrower Type', 'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
                'registered_account_type' => ['label' => 'Registered Account Type', 'showInTable' => true, 'showInForm' => true, 'type' => 'select'],
                'person_code'             => ['label' => 'Person Code (1=oldest)', 'showInTable' => true, 'showInForm' => true, 'type' => 'text'],
                'start_date'           => ['label' => 'Start Date',   'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'interest_rate'        => ['label' => 'Interest Rate %','showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'principal'            => ['label' => 'Principal',    'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'term_years'           => ['label' => 'Term (years)', 'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'payments_per_year'    => ['label' => 'Pmts/Year',    'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'contracted_payment'   => ['label' => 'Contracted Payment (optional)', 'showInTable' => false, 'showInForm' => true, 'type' => 'text'],
                'regular_payment'      => ['label' => 'Regular Payment','showInTable' => true, 'showInForm' => false],
                'status'               => ['label' => 'Status',       'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'main_gl_liability'    => ['label' => 'GL Liability (Main)', 'showInTable' => false, 'showInForm' => true, 'type' => 'text'],
                'main_gl_interest'     => ['label' => 'GL Interest (Main)', 'showInTable' => false, 'showInForm' => true, 'type' => 'text'],
                'main_gl_cash'         => ['label' => 'GL Cash/Bank (Main)', 'showInTable' => false, 'showInForm' => true, 'type' => 'text'],
                'sub_account_liability'=> ['label' => 'GL Liability (Sub)', 'showInTable' => true,  'showInForm' => true, 'type' => 'text'],
                'sub_account_interest' => ['label' => 'GL Interest (Sub)', 'showInTable' => true,  'showInForm' => true, 'type' => 'text'],
                'sub_account_cash'     => ['label' => 'GL Cash/Bank (Sub)', 'showInTable' => true,  'showInForm' => true, 'type' => 'text'],
            ],
            'fk_ddls' => [
                'borrower_type' => [
                    'customer' => 'Customer',
                    'supplier' => 'Supplier',
                    'employee' => 'Employee',
                    'other'    => 'Other',
                ],
                'registered_account_type' => [
                    'RESP' => 'RESP (Education)',
                    'RRSP' => 'RRSP (Retirement Savings)',
                    'TFSA' => 'TFSA (Tax-Free Savings)',
                    'FHSP' => 'FHSP (First Home Savings)',
                    'RDSP' => 'RDSP (Disability Savings)',
                    'RRIF' => 'RRIF (Retirement Income)',
                    'other'=> 'Other',
                ],
            ],
        ];
    }

    protected function listRows(int $page, int $perPage): array
    {
        $loans = $this->manager->listLoans();
        $offset = ($page - 1) * $perPage;
        $slice = array_slice($loans, $offset, $perPage);
        $out = [];
        foreach ($slice as $loan) {
            $out[] = [
                'id'                   => (int)$loan->id,
                'borrower_name'        => $loan->borrowerName,
                'borrower_type'        => $loan->borrowerType,
                'registered_account_type'=> $loan->registeredAccountType,
                'person_code'          => $loan->personCode,
                'start_date'           => $loan->startDate,
                'interest_rate'        => number_format($loan->interestRate, 2),
                'principal'            => number_format($loan->principal, 2),
                'term_years'           => (int)$loan->termYears,
                'payments_per_year'    => (int)$loan->paymentsPerYear,
                'regular_payment'      => number_format($loan->regularPayment, 2),
                'status'               => $loan->status,
                'sub_account_liability'=> $loan->subAccountLiability ?? '',
                'sub_account_interest' => $loan->subAccountInterest ?? '',
                'sub_account_cash'     => $loan->subAccountCash ?? '',
            ];
        }
        return $out;
    }

    protected function countRows(): int
    {
        return count($this->manager->listLoans());
    }

    protected function findRecord(string $pk): ?array
    {
        try {
            $result = $this->manager->getLoanWithSchedule((int)$pk);
            $loan = $result['loan'];
            $schedule = $result['schedule'];
        } catch (\Ksfraser\Amortization\Exception\LoanNotFoundException $e) {
            return null;
        }
        return [
            'id'                   => (int)$loan->id,
            'borrower_name'        => $loan->borrowerName,
            'borrower_type'        => $loan->borrowerType,
            'registered_account_type'=> $loan->registeredAccountType,
            'person_code'          => $loan->personCode,
            'start_date'           => $loan->startDate,
            'interest_rate'        => (float)$loan->interestRate,
            'principal'            => (float)$loan->principal,
            'term_years'           => (int)$loan->termYears,
            'payments_per_year'    => (int)$loan->paymentsPerYear,
            'contracted_payment'   => $loan->contractedPayment !== null ? (float)$loan->contractedPayment : '',
            'regular_payment'      => (float)$loan->regularPayment,
            'status'               => $loan->status,
            'main_gl_liability'    => $loan->mainGlLiability ?? '',
            'main_gl_interest'     => $loan->mainGlInterest ?? '',
            'main_gl_cash'         => $loan->mainGlCash ?? '',
            'sub_account_liability'=> $loan->subAccountLiability ?? '',
            'sub_account_interest' => $loan->subAccountInterest ?? '',
            'sub_account_cash'     => $loan->subAccountCash ?? '',
            '_schedule'            => $schedule,
        ];
    }

    protected function createRecord(array $data)
    {
        $contracted = $data['contracted_payment'] ?? '';
        $contracted = $contracted === '' ? null : (float)$contracted;
        return $this->manager->originateLoan([
            'borrowerName'         => $data['borrower_name'] ?? '',
            'borrowerType'         => $data['borrower_type'] ?? 'other',
            'registeredAccountType'=> $data['registered_account_type'] ?? 'other',
            'startDate'            => $data['start_date'] ?? '',
            'interestRate'         => (float)($data['interest_rate'] ?? 0.0),
            'principal'            => (float)($data['principal'] ?? 0.0),
            'termYears'            => (int)($data['term_years'] ?? 0),
            'paymentsPerYear'      => (int)($data['payments_per_year'] ?? 12),
            'contractedPayment'    => $contracted,
            'mainGlLiability'      => $data['main_gl_liability'] ?? null,
            'mainGlInterest'       => $data['main_gl_interest'] ?? null,
            'mainGlCash'           => $data['main_gl_cash'] ?? null,
        ]);
    }

    protected function updateRecord(string $pk, array $data): void
    {
        // Not supported: loan terms are fixed at origination; delete + re-create instead.
        throw new \RuntimeException('Loan terms cannot be updated. Delete the loan and create a new one.');
    }

    protected function deleteRecord(string $pk): void
    {
        $this->manager->getLoanWithSchedule((int)$pk); // throws if missing
        global $db;
        db_query("DELETE FROM " . TB_PREF . "ksf_amortization_schedule WHERE loan_id = " . (int)$pk, 'Could not delete schedule');
        db_query("DELETE FROM " . TB_PREF . "ksf_amortization_loans WHERE id = " . (int)$pk, 'Could not delete loan');
    }

    /**
     * Render the amortization schedule for the currently-loaded loan below the entry form.
     *
     * @return string
     */
    protected function renderScheduleBelowForm(): string
    {
        $pk = $this->context->getRecordId();
        if ($pk === '') {
            return '';
        }
        $record = $this->findRecord($pk);
        if ($record === null || empty($record['_schedule'])) {
            return '';
        }

        $schedule = $record['_schedule'];
        $loan = new LoanDto([
            'id'            => (int)$record['id'],
            'borrowerName'  => $record['borrower_name'],
            'principal'     => (float)$record['principal'],
            'interestRate'  => (float)$record['interest_rate'],
            'regularPayment'=> (float)$record['regular_payment'],
        ]);

        ob_start();
        echo '<br>';
        echo '<h3>' . _('Amortization Schedule — Loan #') . (int)$loan->id . '</h3>';
        echo '<p>' . _('Borrower: ') . htmlspecialchars($loan->borrowerName)
            . '  |  ' . _('Principal: ') . number_format($loan->principal, 2)
            . '  |  ' . _('Rate: ') . number_format($loan->interestRate, 2) . '%'
            . '  |  ' . _('Regular Payment: ') . number_format($loan->regularPayment, 2)
            . '</p>';

        start_table(TABLESTYLE2, "width='95%'");
        echo '<tr>';
        echo '<th>' . _('#') . '</th>';
        echo '<th>' . _('Date') . '</th>';
        echo '<th>' . _('Beginning Balance') . '</th>';
        echo '<th>' . _('Payment') . '</th>';
        echo '<th>' . _('Principal') . '</th>';
        echo '<th>' . _('Interest') . '</th>';
        echo '<th>' . _('Ending Balance') . '</th>';
        echo '</tr>';
        $totalInterest = 0.0;
        $totalPrincipal = 0.0;
        foreach ($schedule as $row) {
            if (!$row instanceof ScheduleEntryDto) {
                continue;
            }
            $totalInterest += $row->interestPayment;
            $totalPrincipal += $row->principalPayment;
            echo '<tr>';
            echo '<td>' . (int)$row->paymentNumber . '</td>';
            echo '<td>' . htmlspecialchars($row->paymentDate) . '</td>';
            echo '<td>' . number_format($row->beginningBalance, 2) . '</td>';
            echo '<td>' . number_format($row->paymentAmount, 2) . '</td>';
            echo '<td>' . number_format($row->principalPayment, 2) . '</td>';
            echo '<td>' . number_format($row->interestPayment, 2) . '</td>';
            echo '<td>' . number_format($row->endingBalance, 2) . '</td>';
            echo '</tr>';
        }
        echo '<tr>';
        echo '<td colspan="3"><strong>' . _('Totals') . '</strong></td>';
        echo '<td><strong>' . number_format($totalPrincipal + $totalInterest, 2) . '</strong></td>';
        echo '<td><strong>' . number_format($totalPrincipal, 2) . '</strong></td>';
        echo '<td><strong>' . number_format($totalInterest, 2) . '</strong></td>';
        echo '<td>-</td>';
        echo '</tr>';
        end_table(0);
        return (string) ob_get_clean();
    }

    /**
     * Override render to append the schedule block below the entry form.
     *
     * @return void
     */
    public function run(): void
    {
        $this->handlePost();

        echo $this->renderStart();

        $this->renderSummaryTable();
        echo $this->renderEntryForm();
        echo $this->renderScheduleBelowForm();
        echo $this->renderLoanEventsSection();
        echo $this->renderRecurrentJournalSection();

        echo $this->renderEnd();
    }

    /**
     * Route POST actions: save/delete (parent) plus loan events and recurrent
     * journal entries.
     *
     * @return void
     */
    protected function handlePost(): void
    {
        parent::handlePost();

        $post = $_POST;
        $pk = (string) $this->context->getRecordId();

        // Loan event actions arrive as <verb>_<loanId> submit buttons.
        $eventVerbs = ['extra_payment', 'skip_payment', 'double_payment', 'lump_sum_payment'];
        foreach ($eventVerbs as $verb) {
            foreach ($post as $key => $value) {
                if (strpos((string) $key, $verb . '_') === 0 && $value !== '') {
                    $eventPk = substr((string) $key, strlen($verb) + 1);
                    $eventDate = $post[$verb . '_date_' . $eventPk] ?? '';
                    $eventAmount = (float)($post[$verb . '_amount_' . $eventPk] ?? 0.0);
                    $eventNotes  = $post[$verb . '_notes_' . $eventPk] ?? '';
                    try {
                        switch ($verb) {
                            case 'extra_payment':
                                $this->manager->recordExtraPayment((int)$eventPk, $eventDate, $eventAmount, $eventNotes);
                                break;
                            case 'skip_payment':
                                $this->manager->recordSkipPayment((int)$eventPk, $eventDate, $eventAmount, $eventNotes);
                                break;
                            case 'double_payment':
                                $this->manager->recordDoublePayment((int)$eventPk, $eventDate, $eventNotes);
                                break;
                            case 'lump_sum_payment':
                                $this->manager->recordLumpSumPayment((int)$eventPk, $eventDate, $eventAmount, $eventNotes);
                                break;
                        }
                        display_notification(_('Loan event recorded and schedule recalculated.'));
                    } catch (\Exception $e) {
                        display_error($e->getMessage());
                    }
                    return;
                }
            }
        }

        // Recurrent journal actions.
        if (isset($post['generate_journal_' . $pk]) && $post['generate_journal_' . $pk] !== '') {
            try {
                $template = $this->buildTemplate($pk);
                $entries = $this->manager->generateJournalEntries((int)$pk, $template);
                $_SESSION['AMORTIZATION_JOURNAL_ENTRIES_' . $pk] = $entries;
                display_notification(sprintf(_('%d journal entries generated.'), count($entries)));
            } catch (\Exception $e) {
                display_error($e->getMessage());
            }
            return;
        }
        if (isset($post['post_journal_' . $pk]) && $post['post_journal_' . $pk] !== '') {
            try {
                $template = $this->buildTemplate($pk);
                $count = $this->manager->postJournalEntries((int)$pk, $template);
                display_notification(sprintf(_('%d journal entries posted to GL.'), $count));
            } catch (\Exception $e) {
                display_error($e->getMessage());
            }
            return;
        }
    }

    /**
     * Build a RecurrentJournalTemplateDto from the loaded loan's GL accounts.
     *
     * @param string $pk
     * @return \Ksfraser\Amortization\Dto\RecurrentJournalTemplateDto
     */
    private function buildTemplate(string $pk): \Ksfraser\Amortization\Dto\RecurrentJournalTemplateDto
    {
        $record = $this->findRecord($pk);
        return new \Ksfraser\Amortization\Dto\RecurrentJournalTemplateDto(array(
            'loanId'                => (int)$pk,
            'loanLiabilityAccount'  => $record['loan_liability_account'] ?? '',
            'interestExpenseAccount'=> $record['interest_expense_account'] ?? '',
            'cashBankAccount'       => $record['cash_bank_account'] ?? '',
            'startDate'             => $record['start_date'] ?? '',
            'status'                => 'active',
        ));
    }

    /**
     * Render the loan events section — record extra / skip / double / lump-sum
     * payments for the current loan.
     *
     * @return string
     */
    protected function renderLoanEventsSection(): string
    {
        $pk = $this->context->getRecordId();
        if ($pk === '') {
            return '';
        }

        ob_start();
        echo '<br>';
        echo '<h3>' . _('Loan Events') . '</h3>';
        echo '<p>' . _('Record an out-of-schedule payment. Future journal entries are voided and re-posted automatically.') . '</p>';

        $verbs = [
            'extra_payment'   => _('Extra Payment (principal)'),
            'skip_payment'    => _('Skip / Defer Payment'),
            'double_payment'  => _('Double Payment'),
            'lump_sum_payment'=> _('Annual Lump-Sum Payment'),
        ];

        foreach ($verbs as $verb => $label) {
            echo '<form method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF'] ?? '', ENT_QUOTES) . '">';
            echo '<input type="hidden" name="' . $this->getPkField() . '" value="' . htmlspecialchars($pk, ENT_QUOTES) . '">';
            echo '<table class="tablestyle2"><tr>';
            echo '<td>' . $label . '</td>';
            echo '<td>' . _('Date') . ': ' . HtmlHelper::input('text', $verb . '_date_' . $pk, date('Y-m-d'), array('size'=>12)) . '</td>';
            echo '<td>' . _('Amount') . ': ' . HtmlHelper::input('text', $verb . '_amount_' . $pk, '', array('size'=>12)) . '</td>';
            echo '<td>' . _('Notes') . ': ' . HtmlHelper::input('text', $verb . '_notes_' . $pk, '', array('size'=>20)) . '</td>';
            echo '<td><input type="submit" class="inputsubmit" name="' . $verb . '_' . $pk . '" value="' . _('Record') . '" /></td>';
            echo '</tr></table>';
            echo '</form>';
        }
        return (string) ob_get_clean();
    }

    /**
     * Render the recurrent journal entries section — generate and post.
     *
     * @return string
     */
    protected function renderRecurrentJournalSection(): string
    {
        $pk = $this->context->getRecordId();
        if ($pk === '') {
            return '';
        }

        $sessionKey = 'AMORTIZATION_JOURNAL_ENTRIES_' . $pk;
        $entries = isset($_SESSION[$sessionKey]) ? $_SESSION[$sessionKey] : array();

        ob_start();
        echo '<br>';
        echo '<h3>' . _('Recurrent Journal Entries') . '</h3>';
        echo '<p>' . _('Generate and post the principal / interest split for each scheduled payment to the GL.') . '</p>';
        echo '<form method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF'] ?? '', ENT_QUOTES) . '">';
        echo '<input type="hidden" name="' . $this->getPkField() . '" value="' . htmlspecialchars($pk, ENT_QUOTES) . '">';
        echo '<input type="submit" class="inputsubmit" name="generate_journal_' . $pk . '" value="' . _('Generate Entries') . '" />';
        echo ' <input type="submit" class="inputsubmit" name="post_journal_' . $pk . '" value="' . _('Post to GL') . '" />';
        echo '</form>';

        if (!empty($entries)) {
            echo '<h4>' . _('Generated Entries (preview)') . '</h4>';
            start_table(TABLESTYLE2, "width='95%'");
            echo '<tr><th>' . _('Date') . '</th><th>' . _('Reference') . '</th><th>' . _('Account') . '</th><th>' . _('Type') . '</th><th>' . _('Amount') . '</th></tr>';
            foreach ($entries as $entry) {
                foreach ($entry->lines as $line) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($entry->postingDate) . '</td>';
                    echo '<td>' . htmlspecialchars($entry->reference) . '</td>';
                    echo '<td>' . htmlspecialchars($line->account) . '</td>';
                    echo '<td>' . htmlspecialchars($line->type) . '</td>';
                    echo '<td>' . number_format($line->amount, 2) . '</td>';
                    echo '</tr>';
                }
            }
            end_table(0);
        }
        return (string) ob_get_clean();
    }
}
