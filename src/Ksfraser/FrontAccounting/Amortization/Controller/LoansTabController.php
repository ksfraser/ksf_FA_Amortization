<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\Controller;

use ksfraser\FrontAccounting\Common\App\AbstractTabController;
use ksfraser\FrontAccounting\Common\App\TabRegistration;
use ksfraser\FrontAccounting\Amortization\Service\AmortizationManager;
use ksfraser\FrontAccounting\Amortization\Dto\LoanDto;
use ksfraser\FrontAccounting\Amortization\Dto\ScheduleEntryDto;
use ksfraser\HTML\HtmlHelper;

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
                'entity_type'          => ['label' => 'Entity Type',   'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
                'borrower_direction'   => ['label' => 'Direction',     'showInTable' => false, 'showInForm' => true,  'type' => 'select'],
                'borrower'             => ['label' => 'Borrower',      'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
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
                'deferral_period'      => ['label' => 'Deferral Period (months)', 'showInTable' => false, 'showInForm' => true, 'type' => 'select'],
                'interest_start_date'  => ['label' => 'Interest Start Date', 'showInTable' => false, 'showInForm' => true, 'type' => 'date'],
                'grace_period'         => ['label' => 'Grace Period (days)', 'showInTable' => false, 'showInForm' => true, 'type' => 'text'],
                'retroactive_interest' => ['label' => 'Charge Interest from Start Date', 'showInTable' => false, 'showInForm' => true, 'type' => 'select'],
            ],
            'fk_ddls' => [
                'entity_type'          => [
                    'customer' => _('Customer'),
                    'supplier' => _('Supplier'),
                    'employee' => _('Employee'),
                    'user'     => _('User'),
                    'internal' => _('Internal'),
                ],
                'borrower_direction' => [
                    'entity_to_us'  => _('Entity borrows from us'),
                    'us_to_entity'  => _('We borrow from entity'),
                ],
                'borrower'           => [], // populated dynamically via AJAX by entity_type
                'loan_type'            => [
                    'auto'   => _('Auto'),
                    'mortgage' => _('Mortgage'),
                    'other'  => _('Other'),
                ],
                'interest_method'      => [
                    'simple'     => _('Simple Interest'),
                    'compound'   => _('Compound Interest'),
                    'mortgage_2x' => _('Mortgage (2x per year)'),
                ],
                'payments_per_year'    => [
                    '1'  => _('1 (Annual)'),
                    '2'  => _('2 (Semi-annual)'),
                    '12' => _('12 (Monthly)'),
                    '24' => _('24 (Semi-monthly)'),
                    '26' => _('26 (Bi-weekly)'),
                    '52' => _('52 (Weekly)'),
                ],
                'status'               => [
                    'active'    => _('Active'),
                    'paid_off'  => _('Paid Off'),
                    'defaulted' => _('Defaulted'),
                    'written_off' => _('Written Off'),
                ],
                'deferral_period'      => [
                    '0'  => _('0 (No deferral)'),
                    '1'  => _('1 month'),
                    '3'  => _('3 months'),
                    '6'  => _('6 months'),
                    '12' => _('12 months'),
                ],
                'retroactive_interest' => [
                    '0' => _('No'),
                    '1' => _('Yes'),
                ],
                'main_gl_liability'    => $this->glAccountOptions(),
                'main_gl_interest'     => $this->glAccountOptions(),
                'main_gl_cash'         => $this->glAccountOptions(),
                'sub_account_liability'=> $this->glAccountOptions(),
                'sub_account_interest' => $this->glAccountOptions(),
                'sub_account_cash'     => $this->glAccountOptions(),
            ],
        ];
    }

    /**
     * Populate GL account DDL options from FA's chart_master table.
     *
     * @return array<string,string> account_code => account_code - account_name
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
                'loan_name'            => $loan->loanName ?? '',
                'loan_nickname'        => $loan->loanNickname ?? '',
                'borrower_name'        => $loan->borrowerName,
                'entity_type'          => $loan->entityType ?? '',
                'borrower_direction'   => $loan->borrowerDirection ?? '',
                'borrower'             => $loan->personCode ?? '', // person_code stored as borrower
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
        $loans = $this->manager->listLoans();
        return count($loans);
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
            'loan_name'            => $loan->loanName ?? '',
            'loan_nickname'        => $loan->loanNickname ?? '',
            'borrower_name'        => $loan->borrowerName,
            'entity_type'          => $loan->entityType ?? '',
            'borrower_direction'   => $loan->borrowerDirection ?? '',
                'borrower'             => $loan->personCode ?? '',
                'loan_type'            => $loan->loanType ?? '',
                'interest_method'      => $loan->interestMethod ?? '',
                'start_date'           => $loan->startDate,
                'interest_rate'        => (float)$loan->interestRate,
                'principal'            => (float)$loan->principal,
                'term_years'           => (int)$loan->termYears,
                'payments_per_year'    => (int)$loan->paymentsPerYear,
                'regular_payment'      => number_format($loan->regularPayment, 2),
                'status'               => $loan->status,
                'deferral_period'      => $loan->deferralPeriod ?? 0,
                'interest_start_date'  => $loan->interestStartDate ?? '',
                'grace_period'         => $loan->gracePeriod ?? 0,
                'retroactive_interest' => $loan->retroactiveInterest ?? 0,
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
            'borrowerName'     => $data['borrower_name'] ?? '',
            'loanName'         => $data['loan_name'] ?? '',
            'loanNickname'     => $data['loan_nickname'] ?? '',
            'entityType'       => $data['entity_type'] ?? '',
            'borrowerType'     => $data['borrower_type'] ?? 'other',
            'borrowerDirection'=> $data['borrower_direction'] ?? '',
            'personCode'       => $data['borrower'] ?? '', // person_code = selected borrower contact
            'loanType'         => $data['loan_type'] ?? 'other',
            'interestMethod'   => $data['interest_method'] ?? 'simple',
            'startDate'        => $data['start_date'] ?? '',
            'interestRate'     => (float)($data['interest_rate'] ?? 0.0),
            'principal'        => (float)($data['principal'] ?? 0.0),
            'termYears'        => (int)($data['term_years'] ?? 0),
            'paymentsPerYear'  => (int)($data['payments_per_year'] ?? 12),
            'contractedPayment'=> $contracted,
            'deferralPeriod'   => (int)($data['deferral_period'] ?? 0),
            'interestStartDate'=> $data['interest_start_date'] ?? '',
            'gracePeriod'      => (int)($data['grace_period'] ?? 0),
            'retroactiveInterest'=> (int)($data['retroactive_interest'] ?? 0),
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
     * Render the entry form with AJAX wiring for borrower DDL population.
     *
     * When entity_type changes, fetches borrowers (contacts/employees/users)
     * via the PERSON_CODE_LIST hook responder and repopulates the borrower select.
     *
     * @return string
     */
    protected function renderEntryForm(): string
    {
        $html = parent::renderEntryForm();

        $html .= <<<HTML
<script>
(function() {
    var entityTypeSel = document.getElementById('entity_type');
    var borrowerSel = document.getElementById('borrower');

    if (!entityTypeSel || !borrowerSel) {
        return;
    }

    function fetchBorrowers() {
        var et = entityTypeSel.value;
        if (!et) {
            borrowerSel.innerHTML = '<option value="">' + escapeHtml('Select a borrower...') + '</option>';
            return;
        }
        var url = 'index.php?action=person_codes&entity_type=' + encodeURIComponent(et);
        fetch(url)
            .then(function(r) { return r.json(); })
            .then(function(opts) {
                borrowerSel.innerHTML = '<option value="">' + escapeHtml('Select a borrower...') + '</option>';
                Object.keys(opts).forEach(function(code) {
                    var opt = document.createElement('option');
                    opt.value = code;
                    opt.textContent = opts[code];
                    borrowerSel.appendChild(opt);
                });
            })
            .catch(function() {
                borrowerSel.innerHTML = '<option value="">' + escapeHtml('Error loading borrowers') + '</option>';
            });
    }

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    entityTypeSel.addEventListener('change', fetchBorrowers);

    // Populate on load if a value is already set (edit mode)
    if (entityTypeSel.value) {
        fetchBorrowers();
    }

    // BNPL co-calculation: grace_period <-> interest_start_date
    var deferralSel = document.getElementById('deferral_period');
    var interestStartSel = document.getElementById('interest_start_date');
    var gracePeriodSel = document.getElementById('grace_period');
    var startDateSel = document.getElementById('start_date');

    if (interestStartSel && gracePeriodSel && startDateSel) {
        function daysBetween(date1, date2) {
            var d1 = new Date(date1);
            var d2 = new Date(date2);
            var diff = Math.abs(d2.getTime() - d1.getTime());
            return Math.ceil(diff / (1000 * 60 * 60 * 24));
        }

        function addDays(dateStr, days) {
            var d = new Date(dateStr);
            d.setDate(d.getDate() + days);
            var month = String(d.getMonth() + 1).padStart(2, '0');
            var day = String(d.getDate()).padStart(2, '0');
            var year = d.getFullYear();
            return year + '-' + month + '-' + day;
        }

        interestStartSel.addEventListener('change', function() {
            if (startDateSel.value) {
                var days = daysBetween(startDateSel.value, interestStartSel.value);
                gracePeriodSel.value = days;
            }
        });

        gracePeriodSel.addEventListener('change', function() {
            if (startDateSel.value && gracePeriodSel.value) {
                interestStartSel.value = addDays(startDateSel.value, parseInt(gracePeriodSel.value));
            }
        });
    }
})();
</script>
HTML;

        return $html;
    }

}
