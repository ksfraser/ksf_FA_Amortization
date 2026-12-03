<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\Controller;

use Ksfraser\FrontAccounting\Common\App\AbstractTabController;
use Ksfraser\FrontAccounting\Amortization\Service\AmortizationManager;
use Ksfraser\Amortization\Dto\LoanDto;
use Ksfraser\Amortization\Dto\ScheduleEntryDto;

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
                'id'             => ['label' => 'Loan #', 'showInTable' => true,  'showInForm' => false],
                'borrower_name'  => ['label' => 'Borrower Name',  'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'borrower_type'  => ['label' => 'Borrower Type',  'showInTable' => true,  'showInForm' => true,  'type' => 'select'],
                'start_date'     => ['label' => 'Start Date',     'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'interest_rate'  => ['label' => 'Interest Rate %','showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'principal'      => ['label' => 'Principal',      'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'term_years'     => ['label' => 'Term (years)',   'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'payments_per_year' => ['label' => 'Pmts/Year',   'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
                'contracted_payment' => ['label' => 'Contracted Payment (optional)', 'showInTable' => false, 'showInForm' => true, 'type' => 'text'],
                'regular_payment' => ['label' => 'Regular Payment','showInTable' => true, 'showInForm' => false],
                'status'         => ['label' => 'Status',         'showInTable' => true,  'showInForm' => true,  'type' => 'text'],
            ],
            'fk_ddls' => [
                'borrower_type' => [
                    'customer' => 'Customer',
                    'supplier' => 'Supplier',
                    'employee' => 'Employee',
                    'other'    => 'Other',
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
                'id'               => (int)$loan->id,
                'borrower_name'    => $loan->borrowerName,
                'borrower_type'    => $loan->borrowerType,
                'start_date'       => $loan->startDate,
                'interest_rate'    => number_format($loan->interestRate, 2),
                'principal'        => number_format($loan->principal, 2),
                'term_years'       => (int)$loan->termYears,
                'payments_per_year'=> (int)$loan->paymentsPerYear,
                'regular_payment'  => number_format($loan->regularPayment, 2),
                'status'           => $loan->status,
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
            'id'                => (int)$loan->id,
            'borrower_name'     => $loan->borrowerName,
            'borrower_type'     => $loan->borrowerType,
            'start_date'        => $loan->startDate,
            'interest_rate'     => (float)$loan->interestRate,
            'principal'         => (float)$loan->principal,
            'term_years'        => (int)$loan->termYears,
            'payments_per_year' => (int)$loan->paymentsPerYear,
            'contracted_payment'=> $loan->contractedPayment !== null ? (float)$loan->contractedPayment : '',
            'regular_payment'   => (float)$loan->regularPayment,
            'status'            => $loan->status,
            '_schedule'         => $schedule,
        ];
    }

    protected function createRecord(array $data)
    {
        $contracted = $data['contracted_payment'] ?? '';
        $contracted = $contracted === '' ? null : (float)$contracted;
        return $this->manager->originateLoan([
            'borrowerName'     => $data['borrower_name'] ?? '',
            'borrowerType'     => $data['borrower_type'] ?? 'other',
            'startDate'        => $data['start_date'] ?? '',
            'interestRate'     => (float)($data['interest_rate'] ?? 0.0),
            'principal'        => (float)($data['principal'] ?? 0.0),
            'termYears'        => (int)($data['term_years'] ?? 0),
            'paymentsPerYear'  => (int)($data['payments_per_year'] ?? 12),
            'contractedPayment'=> $contracted,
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

        echo $this->renderEnd();
    }
}
