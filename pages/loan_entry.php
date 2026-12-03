<?php
declare(strict_types=1);

/**
 * Loan entry page — create/edit a loan and calculate its amortization schedule.
 *
 * GET  : renders the entry form (pre-filled when loan_id is supplied).
 * POST : persists the loan, calculates the schedule, posts GL entries.
 *
 * @package ksf_FA_Amortization
 * @since   1.0.0
 *
 * @BABOK Related: FR-AM-001-001 (register loan)
 * @BABOK Related: FR-AM-002 (schedule calculation)
 * @BABOK Related: FR-AM-003 (GL journal entries)
 */

use Ksfraser\HTML\HtmlHelper;

global $db;

$manager = new \Ksfraser\FrontAccounting\Amortization\Service\AmortizationManager(TB_PREF);

$loanId = isset($_REQUEST['loan_id']) ? (int)$_REQUEST['loan_id'] : 0;
$loan = null;
$schedule = array();

if ($loanId > 0) {
    try {
        $result = $manager->getLoanWithSchedule($loanId);
        $loan = $result['loan'];
        $schedule = $result['schedule'];
    } catch (\Ksfraser\Amortization\Exception\LoanNotFoundException $e) {
        display_error($e->getMessage());
    }
}

$inputError = false;
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $borrowerName   = trim($_POST['borrower_name'] ?? '');
    $borrowerType   = trim($_POST['borrower_type'] ?? 'other');
    $startDate      = trim($_POST['start_date'] ?? '');
    $interestRate   = (float)($_POST['interest_rate'] ?? 0.0);
    $principal      = (float)($_POST['principal'] ?? 0.0);
    $termYears      = (int)($_POST['term_years'] ?? 0);
    $paymentsPerYear= (int)($_POST['payments_per_year'] ?? 12);
    $contracted     = trim($_POST['contracted_payment'] ?? '');
    $contracted     = $contracted === '' ? null : (float)$contracted;

    if ($borrowerName === '') {
        display_error(_("Borrower name is required."));
        $inputError = true;
    }
    if ($principal <= 0.0) {
        display_error(_("Principal must be greater than 0."));
        $inputError = true;
    }
    if ($interestRate < 0.0) {
        display_error(_("Interest rate cannot be negative."));
        $inputError = true;
    }
    if ($termYears <= 0) {
        display_error(_("Term (years) must be greater than 0."));
        $inputError = true;
    }
    if ($paymentsPerYear <= 0) {
        display_error(_("Payments per year must be greater than 0."));
        $inputError = true;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
        display_error(_("Start date must be YYYY-MM-DD."));
        $inputError = true;
    }

    if (!$inputError) {
        try {
            $newId = $manager->originateLoan(array(
                'borrowerName'     => $borrowerName,
                'borrowerType'     => $borrowerType,
                'startDate'        => $startDate,
                'interestRate'     => $interestRate,
                'principal'        => $principal,
                'termYears'        => $termYears,
                'paymentsPerYear'  => $paymentsPerYear,
                'contractedPayment'=> $contracted,
            ));
            display_notification(_("Loan #") . $newId . _(" registered and schedule calculated."));
            header('Location: ' . htmlspecialchars($_SERVER['PHP_SELF'] . '?view=loan_entry&loan_id=' . $newId));
            exit;
        } catch (\Exception $e) {
            display_error($e->getMessage());
            $inputError = true;
        }
    }
}

// Defaults for a fresh form.
$borrowerName   = $loan ? $loan->borrowerName : (isset($_POST['borrower_name']) ? $_POST['borrower_name'] : '');
$borrowerType   = $loan ? $loan->borrowerType : (isset($_POST['borrower_type']) ? $_POST['borrower_type'] : 'other');
$startDate      = $loan ? $loan->startDate : (isset($_POST['start_date']) ? $_POST['start_date'] : date('Y-m-d'));
$interestRate   = $loan ? $loan->interestRate : (isset($_POST['interest_rate']) ? $_POST['interest_rate'] : '');
$principal      = $loan ? $loan->principal : (isset($_POST['principal']) ? $_POST['principal'] : '');
$termYears      = $loan ? $loan->termYears : (isset($_POST['term_years']) ? $_POST['term_years'] : '');
$paymentsPerYear= $loan ? $loan->paymentsPerYear : (isset($_POST['payments_per_year']) ? $_POST['payments_per_year'] : 12);
$contracted     = $loan ? ($loan->contractedPayment !== null ? $loan->contractedPayment : '')
    : (isset($_POST['contracted_payment']) ? $_POST['contracted_payment'] : '');

start_table(TABLESTYLE2, "width='60%'");

echo '<tr><td colspan="2">' . HtmlHelper::element('h3', _("Register a New Loan")) . '</td></tr>';

echo '<form method="post" action="' . HtmlHelper::escape($_SERVER['PHP_SELF'] . '?view=loan_entry') . '">';

echo '<tr>';
echo '<td>' . _("Borrower Name") . '</td>';
echo '<td>' . HtmlHelper::input('text', 'borrower_name', htmlspecialchars($borrowerName), array('size'=>40)) . '</td>';
echo '</tr>';

echo '<tr>';
echo '<td>' . _("Borrower Type") . '</td>';
echo '<td>' . HtmlHelper::select('borrower_type', array(
    'customer' => _('Customer'),
    'supplier' => _('Supplier'),
    'employee' => _('Employee'),
    'other'    => _('Other'),
), $borrowerType) . '</td>';
echo '</tr>';

echo '<tr>';
echo '<td>' . _("Start Date (YYYY-MM-DD)") . '</td>';
echo '<td>' . HtmlHelper::input('text', 'start_date', htmlspecialchars($startDate), array('size'=>12)) . '</td>';
echo '</tr>';

echo '<tr>';
echo '<td>' . _("Annual Interest Rate (%)") . '</td>';
echo '<td>' . HtmlHelper::input('text', 'interest_rate', htmlspecialchars($interestRate), array('size'=>10)) . '</td>';
echo '</tr>';

echo '<tr>';
echo '<td>' . _("Initial Principal") . '</td>';
echo '<td>' . HtmlHelper::input('text', 'principal', htmlspecialchars($principal), array('size'=>15)) . '</td>';
echo '</tr>';

echo '<tr>';
echo '<td>' . _("Term (years)") . '</td>';
echo '<td>' . HtmlHelper::input('text', 'term_years', htmlspecialchars($termYears), array('size'=>6)) . '</td>';
echo '</tr>';

echo '<tr>';
echo '<td>' . _("Payments per Year") . '</td>';
echo '<td>' . HtmlHelper::input('text', 'payments_per_year', htmlspecialchars($paymentsPerYear), array('size'=>6)) . '</td>';
echo '</tr>';

echo '<tr>';
echo '<td>' . _("Contracted Payment (optional)") . '</td>';
echo '<td>' . HtmlHelper::input('text', 'contracted_payment', htmlspecialchars($contracted), array('size'=>15))
    . ' <span style="color:#666;">' . _("Leave blank to calculate via PMT formula") . '</span>' . '</td>';
echo '</tr>';

echo '<tr><td colspan="2"><hr></td></tr>';

echo '<tr>';
echo '<td>' . _("Action") . '</td>';
echo '<td>';
echo '<input type="submit" class="inputsubmit" value="' . _("Register Loan") . '" />';
if ($loanId > 0) {
    echo ' <input type="submit" class="inputsubmit" name="delete" value="' . _("Delete Loan") . '" onclick="return confirm(\'' . _("Delete this loan and its schedule?") . '\')" />';
}
echo '</td>';
echo '</tr>';

echo '</form>';
end_table(0);

// Schedule display.
if ($loan !== null && count($schedule) > 0) {
    echo '<br>';
    echo '<h3>' . _("Amortization Schedule — Loan #") . (int)$loan->id . '</h3>';
    echo '<p>' . _("Borrower: ") . htmlspecialchars($loan->borrowerName)
        . '  |  ' . _("Principal: ") . number_format($loan->principal, 2)
        . '  |  ' . _("Rate: ") . number_format($loan->interestRate, 2) . '%'
        . '  |  ' . _("Regular Payment: ") . number_format($loan->regularPayment, 2)
        . '</p>';

    start_table(TABLESTYLE2, "width='95%'");
    echo '<tr>';
    echo '<th>' . _("#") . '</th>';
    echo '<th>' . _("Date") . '</th>';
    echo '<th>' . _("Beginning Balance") . '</th>';
    echo '<th>' . _("Payment") . '</th>';
    echo '<th>' . _("Principal") . '</th>';
    echo '<th>' . _("Interest") . '</th>';
    echo '<th>' . _("Ending Balance") . '</th>';
    echo '</tr>';
    $totalInterest = 0.0;
    $totalPrincipal = 0.0;
    foreach ($schedule as $row) {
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
    echo '<td colspan="3"><strong>' . _("Totals") . '</strong></td>';
    echo '<td><strong>' . number_format($totalPrincipal + $totalInterest, 2) . '</strong></td>';
    echo '<td><strong>' . number_format($totalPrincipal, 2) . '</strong></td>';
    echo '<td><strong>' . number_format($totalInterest, 2) . '</strong></td>';
    echo '<td>-</td>';
    echo '</tr>';
    end_table(0);
}
