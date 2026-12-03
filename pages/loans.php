<?php
declare(strict_types=1);

/**
 * Loans summary page — data-entry list of registered loans.
 *
 * Included by AbstractAppShell::dispatch() inside the FA page wrapper
 * (page() already called by the front controller). Renders a paged summary
 * table and an "Add Loan" button linking to the loan_entry tab.
 *
 * @package ksf_FA_Amortization
 * @since   1.0.0
 *
 * @BABOK Related: FR-AM-001-002 (view loan register)
 */

global $db;

$manager = new \Ksfraser\FrontAccounting\Amortization\Service\AmortizationManager(TB_PREF);
$loans = $manager->listLoans();

$page = max(1, (int)($_REQUEST['page'] ?? 1));
$perPage = 20;
$total = count($loans);
$pageCount = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;
$pageLoans = array_slice($loans, $offset, $perPage);

start_table(TABLESTYLE2, "width='95%'");
echo '<tr>';
echo '<th>' . _("Loan #") . '</th>';
echo '<th>' . _("Borrower") . '</th>';
echo '<th>' . _("Type") . '</th>';
echo '<th>' . _("Start Date") . '</th>';
echo '<th>' . _("Principal") . '</th>';
echo '<th>' . _("Rate %") . '</th>';
echo '<th>' . _("Term (yr)") . '</th>';
echo '<th>' . _("Payments") . '</th>';
echo '<th>' . _("Regular Payment") . '</th>';
echo '<th>' . _("Status") . '</th>';
echo '<th>' . _("Actions") . '</th>';
echo '</tr>';

if (empty($pageLoans)) {
    echo '<tr><td colspan="11"><em>' . _("No loans yet.") . '</em></td></tr>';
} else {
    foreach ($pageLoans as $loan) {
        $editUrl = $_SERVER['PHP_SELF'] . '?view=loan_entry&loan_id=' . (int)$loan->id;
        echo '<tr class="oddrow">';
        echo '<td>' . (int)$loan->id . '</td>';
        echo '<td>' . htmlspecialchars($loan->borrowerName, ENT_QUOTES) . '</td>';
        echo '<td>' . htmlspecialchars($loan->borrowerType, ENT_QUOTES) . '</td>';
        echo '<td>' . htmlspecialchars($loan->startDate, ENT_QUOTES) . '</td>';
        echo '<td>' . number_format($loan->principal, 2) . '</td>';
        echo '<td>' . number_format($loan->interestRate, 2) . '</td>';
        echo '<td>' . (int)$loan->termYears . '</td>';
        echo '<td>' . (int)$loan->paymentsPerYear . '</td>';
        echo '<td>' . number_format($loan->regularPayment, 2) . '</td>';
        echo '<td>' . htmlspecialchars($loan->status, ENT_QUOTES) . '</td>';
        echo '<td><a href="' . htmlspecialchars($editUrl, ENT_QUOTES) . '">' . _("View") . '</a></td>';
        echo '</tr>';
    }
}
end_table(0);

// Pager.
if ($pageCount > 1) {
    echo '<div style="float:right;margin-top:6px;">';
    for ($p = 1; $p <= $pageCount; $p++) {
        $active = $p === $page;
        $url = $_SERVER['PHP_SELF'] . '?view=loans&page=' . $p;
        echo '<a href="' . htmlspecialchars($url, ENT_QUOTES) . '"'
            . ($active ? ' style="font-weight:bold;text-decoration:underline;"' : '')
            . '>' . $p . '</a> ';
    }
    echo '</div>';
}

echo '<p><a href="' . htmlspecialchars($_SERVER['PHP_SELF'] . '?view=loan_entry', ENT_QUOTES) . '">'
    . _("Add New Loan") . '</a></p>';
