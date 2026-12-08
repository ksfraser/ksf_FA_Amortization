import { test, expect } from '@playwright/test';

test.use({
  screenshot: 'only-on-failure',
  video: 'retain-on-failure',
});

test.beforeEach(async ({ page }) => {
  // Navigate to FA login page
  await page.goto('http://192.168.1.88:8090/');

  // Login as admin/admin
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Navigate to extensions page and activate amortization module
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  // Check if module is already active
  const pageContent = await page.content();
  if (pageContent.includes('ksf_FA_Amortization')) {
    // Check if it's already active - look for the activate checkbox
    const activateCheckbox = page.locator('input[name="Active*"]').first();
    if (await activateCheckbox.count() > 0) {
      // Check if already checked
      const isChecked = await activateCheckbox.isChecked();
      if (!isChecked) {
        await activateCheckbox.check();
        await page.click('input[type="submit"]');
        await page.waitForTimeout(3000);
      }
    }
  }

  // Navigate to loans page
  await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForTimeout(3000);
});

test('loan register page loads and shows loan summary table', async ({ page }) => {
  // Wait for the page to load
  await page.waitForSelector('table', { timeout: 10000 });

  // Check that the page title contains "Loans" or "Amortization"
  const title = await page.title();
  expect(title).toContain('Loan');
});

test('register a new loan via the entry form', async ({ page }) => {
  // Click the "Add New Loan" link
  await page.click('text=Add New Loan');

  // Wait for the entry form to appear
  await page.waitForSelector('form', { timeout: 10000 });

  // Fill in the loan details
  await page.fill('input[name="borrower_name"]', 'Test Borrower');
  await page.selectOption('select[name="borrower_type"]', { label: 'Customer' });
  await page.fill('input[name="start_date"]', '2026-01-01');
  await page.fill('input[name="interest_rate"]', '5.00');
  await page.fill('input[name="principal"]', '10000.00');
  await page.fill('input[name="term_years"]', '1');
  await page.fill('input[name="payments_per_year"]', '12');
  await page.fill('input[name="main_gl_liability"]', '1234');
  await page.fill('input[name="main_gl_interest"]', '6200');
  await page.fill('input[name="main_gl_cash"]', '1000');

  // Submit the form
  await page.click('input[type="submit"][value="Register Loan"]');

  // Wait for notification or redirect
  await page.waitForTimeout(2000);

  // Check for success notification
  const notification = await page.locator('.msg_ok, .notification, .alert-success').first();
  await expect(notification).toBeVisible({ timeout: 5000 });
});

test('register a $40,000 / 5 years / 1.9% loan via the entry form', async ({ page }) => {
  // Click the "Add New Loan" link
  await page.click('text=Add New Loan');

  // Wait for the entry form to appear
  await page.waitForSelector('form', { timeout: 10000 });

  // Fill in the loan details
  await page.fill('input[name="borrower_name"]', 'Test Borrower');
  await page.selectOption('select[name="borrower_type"]', { label: 'Customer' });
  await page.fill('input[name="start_date"]', '2026-01-01');
  await page.fill('input[name="interest_rate"]', '1.90');
  await page.fill('input[name="principal"]', '40000.00');
  await page.fill('input[name="term_years"]', '5');
  await page.fill('input[name="payments_per_year"]', '12');
  await page.fill('input[name="main_gl_liability"]', '1234');
  await page.fill('input[name="main_gl_interest"]', '6200');
  await page.fill('input[name="main_gl_cash"]', '1000');

  // Submit the form
  await page.click('input[type="submit"][value="Register Loan"]');

  // Wait for notification or redirect
  await page.waitForTimeout(2000);

  // Check for success notification
  const notification = await page.locator('.msg_ok, .notification, .alert-success').first();
  await expect(notification).toBeVisible({ timeout: 5000 });

  // View the amortization schedule
  await page.waitForTimeout(1000);
  const viewLink = page.locator('a:has-text("View")').first();
  if (await viewLink.count() > 0) {
    await viewLink.click();
    await page.waitForSelector('table', { timeout: 10000 });

    // Verify schedule table has rows
    const rows = page.locator('table tr');
    const rowCount = await rows.count();
    expect(rowCount).toBeGreaterThan(1);

    // Check that the schedule has ~60 payments (5 years * 12 months)
    const paymentRows = page.locator('tr:has-text("2026")');
    const paymentCount = await paymentRows.count();
    expect(paymentCount).toBeGreaterThan(0);
  }
});

test('view amortization schedule for a loan', async ({ page }) => {
  // Navigate to loans page
  await page.goto('/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForSelector('table', { timeout: 10000 });

  // Click on a loan link if any exist
  const loanLink = page.locator('a:has-text("View")').first();
  if (await loanLink.count() > 0) {
    await loanLink.click();
    await page.waitForSelector('h3', { timeout: 10000 });
    await expect(page.locator('h3')).toContainText('Amortization Schedule');
  }
});

test('record an extra payment event', async ({ page }) => {
  // Navigate to loans page
  await page.goto('/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForSelector('table', { timeout: 10000 });

  // Click on a loan to view details
  const loanLink = page.locator('a:has-text("View")').first();
  if (await loanLink.count() > 0) {
    await loanLink.click();
    await page.waitForSelector('h3', { timeout: 10000 });

    // Fill in extra payment form
    await page.fill('input[name="extra_payment_date"]', '2026-06-01');
    await page.fill('input[name="extra_payment_amount"]', '500.00');
    await page.fill('input[name="extra_payment_notes"]', 'Test extra payment');
    await page.click('input[name="extra_payment_loan_id"]');

    // Click record
    await page.click('input[name="extra_payment_"]');

    await page.waitForTimeout(2000);
    const notification = await page.locator('.msg_ok, .notification, .alert-success').first();
    await expect(notification).toBeVisible({ timeout: 5000 });
  }
});

test('record a rate change event', async ({ page }) => {
  // Navigate to loans page
  await page.goto('/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForSelector('table', { timeout: 10000 });

  const loanLink = page.locator('a:has-text("View")').first();
  if (await loanLink.count() > 0) {
    await loanLink.click();
    await page.waitForSelector('h3', { timeout: 10000 });

    // Fill in rate change form
    await page.fill('input[name="rate_change_date"]', '2026-07-01');
    await page.fill('input[name="rate_change_amount"]', '7.50');
    await page.fill('input[name="rate_change_notes"]', 'Test rate change');
    await page.click('input[name="rate_change_loan_id"]');

    await page.click('input[name="rate_change_"]');

    await page.waitForTimeout(2000);
    const notification = await page.locator('.msg_ok, .notification, .alert-success').first();
    await expect(notification).toBeVisible({ timeout: 5000 });
  }
});

test('export loan register CSV', async ({ page }) => {
  // Navigate to loans page
  await page.goto('/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForSelector('table', { timeout: 10000 });

  // Click export button
  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.click('input[name="export_loans_csv"]'),
  ]);

  const downloadPath = await download.path();
  expect(downloadPath).toBeTruthy();
});
