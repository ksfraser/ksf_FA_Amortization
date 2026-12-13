<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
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
 *
 * @note Requires ksf_FA_ManageGL module to be active for GL sub-account
 *       calculation (suffix map). Without it, sub-account codes cannot be
 *       generated.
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
                'loan_name'            => ['label' => 'Loan Name',     'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'loan_nickname'        => ['label' => 'Loan Nickname', 'showInTable' => false, 'showInForm' => true,  'type' => 'text'],
                'borrower_name'        => ['label' => 'Borrower Name', 'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'loan_name'            => ['label' => 'Loan Name',     'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'loan_nickname'        => ['label' => 'Loan Nickname', 'showInTable' => false, 'showInForm' => true,  'type' => 'text'],
                'borrower_type'        => ['label' => 'Entity / Borrower Type', 'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
                'borrower_direction'   => ['label' => 'Direction',     'showInTable' => false, 'showInForm' => true,  'type' => 'select'],
                'person_code'          => ['label' => 'Person Code',   'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
                'loan_type'            => ['label' => 'Loan Type',     'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
                'interest_method'      => ['label' => 'Interest Method','showInTable' => false, 'showInForm' => true,  'type' => 'select'],
                'start_date'           => ['label' => 'Start Date',   'showInTable' => true,  'showInForm' => true,  'type' => 'date'],
                'interest_rate'        => ['label' => 'Interest Rate %','showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'principal'            => ['label' => 'Principal',    'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'term_years'           => ['label' => 'Term (years)', 'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'payments_per_year'    => ['label' => 'Payments/Year', 'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
                'contracted_payment'   => ['label' => 'Contracted Payment (optional)', 'showInTable' => false, 'showInForm' => true, 'type' => 'text'],
                'regular_payment'      => ['label' => 'Regular Payment','showInTable' => true, 'showInForm' => false],
                'status'               => ['label' => 'Status',       'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
                'main_gl_liability'    => ['label' => 'GL Liability', 'showInTable' => false, 'showInForm' => true, 'type' => 'select'],
                'main_gl_interest'     => ['label' => 'GL Interest',  'showInTable' => false, 'showInForm' => true, 'type' => 'select'],
                'main_gl_cash'         => ['label' => 'GL Cash/Bank', 'showInTable' => false, 'showInForm' => true, 'type' => 'select'],
                'sub_account_liability'=> ['label' => 'GL Liability (Sub)', 'showInTable' => true,  'showInForm' => true, 'type' => 'select'],
                'sub_account_interest' => ['label' => 'GL Interest (Sub)', 'showInTable' => true,  'showInForm' => true, 'type' => 'select'],
                'sub_account_cash'     => ['label' => 'GL Cash/Bank (Sub)', 'showInTable' => true,  'showInForm' => true, 'type' => 'select'],
            ],
            'fk_ddls' => [
                'borrower_type' => [
                    'customer' => 'Customer',
                    'supplier' => 'Supplier',
                    'employee' => 'Employee',
                    'user'     => 'User',
                    'internal' => 'Internal',
                    'other'    => 'Other',
                ],
                'borrower_direction' => [
                    'entity_to_us'  => 'Entity borrows from us',
                    'us_to_entity'  => 'We borrow from entity',
                ],
                'person_code'          => [], // populated dynamically via AJAX by entity type
                'loan_type'            => [
                    'auto'   => 'Auto',
                    'mortgage' => 'Mortgage',
                    'other'  => 'Other',
                ],
                'interest_method'      => [
                    'simple'     => 'Simple Interest',
                    'compound'   => 'Compound Interest',
                    'mortgage_2x' => 'Mortgage (2x per year)',
                ],
                'payments_per_year'    => [
                    '1'  => '1 (Annual)',
                    '2'  => '2 (Semi-annual)',
                    '12' => '12 (Monthly)',
                    '24' => '24 (Semi-monthly)',
                    '26' => '26 (Bi-weekly)',
                    '52' => '52 (Weekly)',
                ],
                'status'               => [
                    'active'    => 'Active',
                    'paid_off'  => 'Paid Off',
                    'defaulted' => 'Defaulted',
                    'written_off' => 'Written Off',
                ],
                'main_gl_liability'    => $this->glAccountOptions(),
                'main_gl_interest'     => $this->glAccountOptions(),
                'main_gl_cash'         => $this->glAccountOptions(),
                'sub_account_liability'=> $this->glAccountOptions(), // populated dynamically - GL sub-accounts
                'sub_account_interest' => $this->glAccountOptions(), // populated dynamically - GL sub-accounts
                'sub_account_cash'     => $this->glAccountOptions(), // populated dynamically - GL sub-accounts
            ],
        ];
    }

    /**
     * Populate GL account DDL options from FA's chart_master table.
     *
     * @return array<string,string> account_code => account_name
     */
    private function glAccountOptions(): array
    {
        global $db;
        $options = [];
        try {
            $res = db_query(
                "SELECT account_code, account_name FROM " . TB_PREF . "chart_master
                 ORDER BY account_code",
                'Could not fetch GL accounts'
            );
            while ($row = db_fetch_assoc($res)) {
                $options[$row['account_code']] = $row['account_code'] . ' - ' . $row['account_name'];
            }
        } catch (\Exception $e) {
            // Leave empty if GL table not available
        }
        return $options;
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
                'loan_name'            => $loan->loanName ?? '',
                'loan_nickname'        => $loan->loanNickname ?? '',
                'borrower_type'        => $loan->borrowerType,
                'borrower_direction'   => $loan->borrowerDirection ?? '',
                'person_code'          => $loan->personCode,
                'loan_type'            => $loan->loanType ?? '',
                'interest_method'      => $loan->interestMethod ?? '',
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
            'loan_name'            => $loan->loanName ?? '',
            'loan_nickname'        => $loan->loanNickname ?? '',
            'borrower_type'        => $loan->borrowerType,
            'borrower_direction'   => $loan->borrowerDirection ?? '',
            'person_code'          => $loan->personCode,
            'loan_type'            => $loan->loanType ?? '',
            'interest_method'      => $loan->interestMethod ?? '',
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
            'loanName'             => $data['loan_name'] ?? '',
            'loanNickname'         => $data['loan_nickname'] ?? '',
            'entityType'           => $data['borrower_type'] ?? 'other',
            'borrowerType'         => $data['borrower_type'] ?? 'other',
            'borrowerDirection'    => $data['borrower_direction'] ?? '',
            'personCode'           => $data['person_code'] ?? '',
            'loanType'             => $data['loan_type'] ?? 'other',
            'interestMethod'       => $data['interest_method'] ?? 'simple',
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

    /**
     * Render the entry form with AJAX wiring for person_code DDL population.
     *
     * When borrower_type changes, fetches person codes via the
     * PERSON_CODE_LIST hook responder and repopulates the person_code select.
     *
     * @return string
     */
    protected function renderEntryForm(): string
    {
        $html = parent::renderEntryForm();

        $html .= <<<HTML
<script>
(function() {
    var entityTypeSel = document.getElementById('borrower_type');
    var personCodeSel = document.getElementById('person_code');

    if (!entityTypeSel || !personCodeSel) {
        return;
    }

    function fetchPersonCodes() {
        var et = entityTypeSel.value;
        if (!et) {
            personCodeSel.innerHTML = '<option value="">' + escapeHtml('Select a person...') + '</option>';
            return;
        }
        var url = 'index.php?action=person_codes&entity_type=' + encodeURIComponent(et);
        fetch(url)
            .then(function(r) { return r.json(); })
            .then(function(opts) {
                personCodeSel.innerHTML = '<option value="">' + escapeHtml('Select a person...') + '</option>';
                Object.keys(opts).forEach(function(code) {
                    var opt = document.createElement('option');
                    opt.value = code;
                    opt.textContent = opts[code];
                    personCodeSel.appendChild(opt);
                });
            })
            .catch(function() {
                personCodeSel.innerHTML = '<option value="">' + escapeHtml('Error loading persons') + '</option>';
            });
    }

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    entityTypeSel.addEventListener('change', fetchPersonCodes);

    // Populate on load if a value is already set (edit mode)
    if (entityTypeSel.value) {
        fetchPersonCodes();
    }
})();
</script>
HTML;

        return $html;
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
        echo $this->renderExportLoansForm();
        echo $this->renderEntryForm();
        echo $this->renderScheduleBelowForm();
        echo $this->renderExportScheduleForm();
        echo $this->renderLoanEventsSection();
        echo $this->renderRecurrentJournalSection();

        echo $this->renderEnd();
    }

    /**
     * Render the export loan register CSV form.
     *
     * @return string
     */
    protected function renderExportLoansForm(): string
    {
        ob_start();
        echo '<form method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF'] ?? '', ENT_QUOTES) . '">';
        echo '<input type="submit" class="inputsubmit" name="export_loans_csv" value="' . _('Export Loan Register (CSV)') . '" />';
        echo '</form>';
        return (string) ob_get_clean();
    }

    /**
     * Render the export schedule CSV form for the selected loan.
     *
     * @return string
     */
    protected function renderExportScheduleForm(): string
    {
        $pk = $this->context->getRecordId();
        if ($pk === '') {
            return '';
        }
        ob_start();
        echo '<form method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF'] ?? '', ENT_QUOTES) . '">';
        echo '<input type="hidden" name="' . $this->getPkField() . '" value="' . htmlspecialchars($pk, ENT_QUOTES) . '">';
        echo '<input type="submit" class="inputsubmit" name="export_schedule_csv_' . $pk . '" value="' . _('Export Schedule (CSV)') . '" />';
        echo '</form>';
        return (string) ob_get_clean();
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
        $eventVerbs = ['extra_payment', 'skip_payment', 'double_payment', 'lump_sum_payment', 'rate_change'];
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
                            case 'rate_change':
                                $this->manager->recordRateChange((int)$eventPk, $eventDate, $eventAmount, $eventNotes);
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

        // Export CSV: loan register or amortization schedule for a single loan.
        if (isset($post['export_loans_csv']) && $post['export_loans_csv'] !== '') {
            $this->exportLoansCsv();
            return;
        }
        if (isset($post['export_schedule_csv_' . $pk]) && $post['export_schedule_csv_' . $pk] !== '' && $pk !== '') {
            $this->exportScheduleCsv((int)$pk);
            return;
        }
    }

    /**
     * Export the loan register as CSV.
     *
     * @return void
     */
    private function exportLoansCsv(): void
    {
        $loans = $this->manager->listLoans();
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="amortization_loans.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'Loan #', 'Borrower Name', 'Borrower Type', 'Person Code',
            'Start Date', 'Interest Rate %', 'Principal', 'Term (Years)',
            'Pmts/Year', 'Regular Payment', 'Status', 'Sub-Account Liability',
            'Sub-Account Interest', 'Sub-Account Cash',
        ]);
        foreach ($loans as $loan) {
            fputcsv($out, [
                (int)$loan->id, $loan->borrowerName, $loan->borrowerType,
                $loan->personCode, $loan->startDate, number_format($loan->interestRate, 2),
                number_format($loan->principal, 2), (int)$loan->termYears,
                (int)$loan->paymentsPerYear, number_format($loan->regularPayment, 2),
                $loan->status, $loan->subAccountLiability ?? '',
                $loan->subAccountInterest ?? '', $loan->subAccountCash ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    /**
     * Export the amortization schedule for a single loan as CSV.
     *
     * @param int $loanId
     * @return void
     */
    private function exportScheduleCsv(int $loanId): void
    {
        try {
            $result = $this->manager->getLoanWithSchedule($loanId);
        } catch (\Ksfraser\Amortization\Exception\LoanNotFoundException $e) {
            display_error($e->getMessage());
            return;
        }
        $loan = $result['loan'];
        $schedule = $result['schedule'];

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="amortization_schedule_loan_' . $loanId . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'Loan #', 'Payment #', 'Payment Date', 'Beginning Balance',
            'Payment Amount', 'Principal Payment', 'Interest Payment', 'Ending Balance',
        ]);
        foreach ($schedule as $row) {
            if (!$row instanceof \Ksfraser\Amortization\Dto\ScheduleEntryDto) {
                continue;
            }
            fputcsv($out, [
                (int)$loan->id, (int)$row->paymentNumber, $row->paymentDate,
                number_format($row->beginningBalance, 2), number_format($row->paymentAmount, 2),
                number_format($row->principalPayment, 2), number_format($row->interestPayment, 2),
                number_format($row->endingBalance, 2),
            ]);
        }
        fclose($out);
        exit;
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

        // Rate change — different fields (new interest rate).
        echo '<form method="post" action="' . htmlspecialchars($_SERVER['PHP_SELF'] ?? '', ENT_QUOTES) . '">';
        echo '<input type="hidden" name="' . $this->getPkField() . '" value="' . htmlspecialchars($pk, ENT_QUOTES) . '">';
        echo '<table class="tablestyle2"><tr>';
        echo '<td>' . _('Change Interest Rate') . '</td>';
        echo '<td>' . _('Effective Date') . ': ' . HtmlHelper::input('text', 'rate_change_date_' . $pk, date('Y-m-d'), array('size'=>12)) . '</td>';
        echo '<td>' . _('New Rate %') . ': ' . HtmlHelper::input('text', 'rate_change_amount_' . $pk, '', array('size'=>12)) . '</td>';
        echo '<td>' . _('Notes') . ': ' . HtmlHelper::input('text', 'rate_change_notes_' . $pk, '', array('size'=>20)) . '</td>';
        echo '<td><input type="submit" class="inputsubmit" name="rate_change_' . $pk . '" value="' . _('Record') . '" /></td>';
        echo '</tr></table>';
        echo '</form>';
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
