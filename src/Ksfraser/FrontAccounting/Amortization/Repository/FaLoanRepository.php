<?php
declare(strict_types=1);

namespace Ksfraser\FrontAccounting\Amortization\Repository;

use Ksfraser\Amortization\Dto\LoanDto;
use Ksfraser\Amortization\Dto\LoanEventDto;
use Ksfraser\Amortization\Dto\LoanRateDto;
use Ksfraser\Amortization\Dto\ScheduleEntryDto;
use Ksfraser\Amortization\Exception\LoanNotFoundException;
use Ksfraser\Amortization\Repository\LoanRepositoryInterface;

/**
 * FA-native implementation of LoanRepositoryInterface.
 *
 * Uses FrontAccounting's procedural db_* API against tables prefixed with
 * TB_PREF. Framework-agnostic business logic never touches this class directly;
 * it is injected by the FA adapter layer.
 *
 * PHP 7.3 compatible.
 *
 * @since 1.0.0
 *
 * @BABOK Related: FR-AM-001-001 (loan register persistence via FA db_* API)
 */
class FaLoanRepository implements LoanRepositoryInterface
{
    /** @var string company table prefix */
    private $prefix;

    public function __construct(string $prefix = '')
    {
        $this->prefix = $prefix;
    }

    private function table(string $name): string
    {
        return $this->prefix . $name;
    }

    public function insert(LoanDto $loan): int
    {
        global $db;
        $sql = "INSERT INTO " . $this->table('ksf_amortization_loans') . "
            (borrower_name, borrower_type, registered_account_type, person_id, person_code, start_date,
             interest_rate, principal, term_years, payments_per_year,
             number_of_payments, contracted_payment, regular_payment, status,
             main_gl_liability, main_gl_interest, main_gl_cash,
             sub_account_liability, sub_account_interest, sub_account_cash,
             created_at)
            VALUES (
                " . db_escape($loan->borrowerName) . ",
                " . db_escape($loan->borrowerType) . ",
                " . db_escape($loan->registeredAccountType) . ",
                " . ($loan->personId === null ? 'NULL' : (int)$loan->personId) . ",
                " . db_escape($loan->personCode) . ",
                '" . db_escape($loan->startDate) . "',
                " . (float)$loan->interestRate . ",
                " . (float)$loan->principal . ",
                " . (int)$loan->termYears . ",
                " . (int)$loan->paymentsPerYear . ",
                " . (int)$loan->numberOfPayments . ",
                " . ($loan->contractedPayment === null ? 'NULL' : (float)$loan->contractedPayment) . ",
                " . (float)$loan->regularPayment . ",
                " . db_escape($loan->status) . ",
                " . db_escape($loan->mainGlLiability) . ",
                " . db_escape($loan->mainGlInterest) . ",
                " . db_escape($loan->mainGlCash) . ",
                " . db_escape($loan->subAccountLiability) . ",
                " . db_escape($loan->subAccountInterest) . ",
                " . db_escape($loan->subAccountCash) . ",
                NOW()
            )";
        if (!db_query($sql, 'Could not insert amortization loan')) {
            return 0;
        }
        return (int)db_insert_id($db, $this->table('ksf_amortization_loans'));
    }

    public function findById(int $id): LoanDto
    {
        global $db;
        $sql = "SELECT * FROM " . $this->table('ksf_amortization_loans')
            . " WHERE id = " . (int)$id;
        $res = db_query($sql, 'Could not fetch amortization loan');
        $row = db_fetch_assoc($res);
        if (!$row) {
            throw new LoanNotFoundException($id);
        }
        return $this->rowToDto($row);
    }

    public function update(LoanDto $loan): void
    {
        global $db;
        if ($loan->id === null) {
            return;
        }
        $sql = "UPDATE " . $this->table('ksf_amortization_loans') . " SET
            borrower_name   = " . db_escape($loan->borrowerName) . ",
            borrower_type   = " . db_escape($loan->borrowerType) . ",
            registered_account_type = " . db_escape($loan->registeredAccountType) . ",
            person_id           = " . ($loan->personId === null ? 'NULL' : (int)$loan->personId) . ",
            person_code           = " . db_escape($loan->personCode) . ",
            start_date      = '" . db_escape($loan->startDate) . "',
            interest_rate   = " . (float)$loan->interestRate . ",
            principal       = " . (float)$loan->principal . ",
            term_years      = " . (int)$loan->termYears . ",
            payments_per_year = " . (int)$loan->paymentsPerYear . ",
            number_of_payments = " . (int)$loan->numberOfPayments . ",
            contracted_payment = " . ($loan->contractedPayment === null ? 'NULL' : (float)$loan->contractedPayment) . ",
            regular_payment  = " . (float)$loan->regularPayment . ",
            status          = " . db_escape($loan->status) . ",
            main_gl_liability   = " . db_escape($loan->mainGlLiability) . ",
            main_gl_interest    = " . db_escape($loan->mainGlInterest) . ",
            main_gl_cash        = " . db_escape($loan->mainGlCash) . ",
            sub_account_liability = " . db_escape($loan->subAccountLiability) . ",
            sub_account_interest  = " . db_escape($loan->subAccountInterest) . ",
            sub_account_cash      = " . db_escape($loan->subAccountCash) . ",
            updated_at      = NOW()
            WHERE id = " . (int)$loan->id;
        db_query($sql, 'Could not update amortization loan');
    }

    public function delete(int $id): void
    {
        global $db;
        db_query("DELETE FROM " . $this->table('ksf_amortization_loans') .
            " WHERE id = " . (int)$id, 'Could not delete amortization loan');
    }

    public function findAll(array $filters = []): array
    {
        global $db;
        $sql = "SELECT * FROM " . $this->table('ksf_amortization_loans');
        $where = array();
        if (!empty($filters['status'])) {
            $where[] = "status = " . db_escape($filters['status']);
        }
        if (!empty($filters['borrowerType'])) {
            $where[] = "borrower_type = " . db_escape($filters['borrowerType']);
        }
        if (!empty($filters['borrowerName'])) {
            $where[] = "borrower_name LIKE " . db_escape('%' . $filters['borrowerName'] . '%');
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id DESC';
        $res = db_query($sql, 'Could not list amortization loans');
        $out = array();
        while ($row = db_fetch_assoc($res)) {
            $out[] = $this->rowToDto($row);
        }
        return $out;
    }

    public function insertSchedule(int $loanId, array $entries): void
    {
        global $db;
        foreach ($entries as $entry) {
            $sql = "INSERT INTO " . $this->table('ksf_amortization_schedule') . "
                (loan_id, payment_number, payment_date, beginning_balance,
                 payment_amount, principal_payment, interest_payment, ending_balance)
                VALUES (
                    " . (int)$loanId . ",
                    " . (int)$entry->paymentNumber . ",
                    '" . db_escape($entry->paymentDate) . "',
                    " . (float)$entry->beginningBalance . ",
                    " . (float)$entry->paymentAmount . ",
                    " . (float)$entry->principalPayment . ",
                    " . (float)$entry->interestPayment . ",
                    " . (float)$entry->endingBalance . "
                )";
            db_query($sql, 'Could not insert amortization schedule row');
        }
    }

    public function findSchedule(int $loanId): array
    {
        global $db;
        $sql = "SELECT * FROM " . $this->table('ksf_amortization_schedule')
            . " WHERE loan_id = " . (int)$loanId
            . " ORDER BY payment_number";
        $res = db_query($sql, 'Could not fetch amortization schedule');
        $out = array();
        while ($row = db_fetch_assoc($res)) {
            $out[] = new ScheduleEntryDto(array(
                'paymentNumber'  => $row['payment_number'],
                'paymentDate'    => $row['payment_date'],
                'beginningBalance'=> (float)$row['beginning_balance'],
                'paymentAmount'  => (float)$row['payment_amount'],
                'principalPayment'=> (float)$row['principal_payment'],
                'interestPayment' => (float)$row['interest_payment'],
                'endingBalance'   => (float)$row['ending_balance'],
                'postedToGl'      => !empty($row['posted_to_gl']),
            ));
        }
        return $out;
    }

    public function insertLoanEvent(int $loanId, LoanEventDto $event): int
    {
        global $db;
        $sql = "INSERT INTO " . $this->table('ksf_amortization_loan_events') . "
            (loan_id, event_type, event_date, amount, notes)
            VALUES (
                " . (int)$loanId . ",
                " . db_escape($event->eventType) . ",
                '" . db_escape($event->eventDate) . "',
                " . (float)$event->amount . ",
                " . db_escape($event->notes) . "
            )";
        if (!db_query($sql, 'Could not insert loan event')) {
            return 0;
        }
        return (int)db_insert_id($db, $this->table('ksf_amortization_loan_events'));
    }

    public function getLoanEvents(int $loanId): array
    {
        global $db;
        $sql = "SELECT * FROM " . $this->table('ksf_amortization_loan_events')
            . " WHERE loan_id = " . (int)$loanId
            . " ORDER BY event_date, id";
        $res = db_query($sql, 'Could not fetch loan events');
        $out = array();
        while ($row = db_fetch_assoc($res)) {
            $out[] = array(
                'id'        => (int)$row['id'],
                'loan_id'   => (int)$row['loan_id'],
                'event_type'=> $row['event_type'],
                'event_date'=> $row['event_date'],
                'amount'    => (float)$row['amount'],
                'notes'     => $row['notes'] ?? '',
            );
        }
        return $out;
    }

    public function insertLoanRate(int $loanId, LoanRateDto $rate): int
    {
        global $db;
        $sql = "INSERT INTO " . $this->table('ksf_amortization_loan_rates') . "
            (loan_id, effective_date, interest_rate, rate_type, notes)
            VALUES (
                " . (int)$loanId . ",
                '" . db_escape($rate->effectiveDate) . "',
                " . (float)$rate->interestRate . ",
                " . db_escape($rate->rateType) . ",
                " . db_escape($rate->notes) . "
            )";
        if (!db_query($sql, 'Could not insert loan rate')) {
            return 0;
        }
        return (int)db_insert_id($db, $this->table('ksf_amortization_loan_rates'));
    }

    public function getLoanRates(int $loanId): array
    {
        global $db;
        $sql = "SELECT * FROM " . $this->table('ksf_amortization_loan_rates')
            . " WHERE loan_id = " . (int)$loanId
            . " ORDER BY effective_date, id";
        $res = db_query($sql, 'Could not fetch loan rates');
        $out = array();
        while ($row = db_fetch_assoc($res)) {
            $out[] = array(
                'id'           => (int)$row['id'],
                'loan_id'      => (int)$row['loan_id'],
                'effective_date'=> $row['effective_date'],
                'interest_rate'=> (float)$row['interest_rate'],
                'rate_type'    => $row['rate_type'],
                'notes'        => $row['notes'] ?? '',
            );
        }
        return $out;
    }

    /**
     * Get all loans for a given person.
     *
     * @param int $personId
     * @return LoanDto[]
     */
    public function findLoansByPersonId(int $personId): array
    {
        global $db;
        $sql = "SELECT * FROM " . $this->table('ksf_amortization_loans')
            . " WHERE person_id = " . (int)$personId
            . " ORDER BY id";
        $res = db_query($sql, 'Could not fetch loans by person');
        $out = array();
        while ($row = db_fetch_assoc($res)) {
            $out[] = $this->rowToDto($row);
        }
        return $out;
    }

    /**
     * Update the person code on a loan.
     *
     * @param int $loanId
     * @param string $personCode
     * @return void
     */
    public function updatePersonCode(int $loanId, string $personCode): void
    {
        global $db;
        db_query("UPDATE " . $this->table('ksf_amortization_loans') . "
            SET person_code = " . db_escape($personCode) . ",
                updated_at = NOW()
            WHERE id = " . (int)$loanId, 'Could not update person code');
    }

    public function replaceScheduleAfter(int $loanId, string $fromDate, array $newRows): void
    {
        global $db;
        // Remove existing rows from fromDate onward.
        db_query("DELETE FROM " . $this->table('ksf_amortization_schedule')
            . " WHERE loan_id = " . (int)$loanId
            . " AND payment_date >= '" . db_escape($fromDate) . "'",
            'Could not delete future schedule rows');

        // Insert the recalculated rows.
        foreach ($newRows as $row) {
            $sql = "INSERT INTO " . $this->table('ksf_amortization_schedule') . "
                (loan_id, payment_number, payment_date, beginning_balance,
                 payment_amount, principal_payment, interest_payment, ending_balance, posted_to_gl)
                VALUES (
                    " . (int)$loanId . ",
                    " . (int)$row->paymentNumber . ",
                    '" . db_escape($row->paymentDate) . "',
                    " . (float)$row->beginningBalance . ",
                    " . (float)$row->paymentAmount . ",
                    " . (float)$row->principalPayment . ",
                    " . (float)$row->interestPayment . ",
                    " . (float)$row->endingBalance . ",
                    " . ($row->postedToGl ? 1 : 0) . "
                )";
            db_query($sql, 'Could not insert recalculated schedule row');
        }
    }

    private function rowToDto(array $row): LoanDto
    {
        return new LoanDto(array(
            'id'                => (int)($row['id'] ?? 0),
            'borrowerName'      => $row['borrower_name'] ?? '',
            'borrowerType'      => $row['borrower_type'] ?? 'other',
            'registeredAccountType' => $row['registered_account_type'] ?? 'other',
            'personId'          => isset($row['person_id']) && $row['person_id'] !== '' ? (int)$row['person_id'] : null,
            'personCode'        => $row['person_code'] ?? '',
            'startDate'         => $row['start_date'] ?? '',
            'interestRate'      => (float)($row['interest_rate'] ?? 0.0),
            'principal'         => (float)($row['principal'] ?? 0.0),
            'termYears'         => (int)($row['term_years'] ?? 0),
            'paymentsPerYear'   => (int)($row['payments_per_year'] ?? 12),
            'numberOfPayments'  => (int)($row['number_of_payments'] ?? 0),
            'contractedPayment' => isset($row['contracted_payment']) && $row['contracted_payment'] !== ''
                ? (float)$row['contracted_payment'] : null,
            'regularPayment'    => (float)($row['regular_payment'] ?? 0.0),
            'status'            => $row['status'] ?? 'active',
            'createdAt'         => $row['created_at'] ?? null,
            'mainGlLiability'   => $row['main_gl_liability'] ?? null,
            'mainGlInterest'    => $row['main_gl_interest'] ?? null,
            'mainGlCash'        => $row['main_gl_cash'] ?? null,
            'subAccountLiability' => $row['sub_account_liability'] ?? null,
            'subAccountInterest'  => $row['sub_account_interest'] ?? null,
            'subAccountCash'      => $row['sub_account_cash'] ?? null,
        ));
    }
}
