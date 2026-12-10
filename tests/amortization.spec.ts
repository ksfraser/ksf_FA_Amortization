import { test, expect } from '@playwright/test';

test.use({
  screenshot: 'only-on-failure',
  video: 'retain-on-failure',
});

test.beforeEach(async ({ page }) => {
  // Login as admin/admin
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Activate the amortization module via Extensions page
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  // Find and activate ksf_FA_Amortization
  const amortizationRows = page.locator('tr:has-text("ksf_FA_Amortization")');
  if (await amortizationRows.count() > 0) {
    const checkbox = amortizationRows.first().locator('input[type="checkbox"]');
    const isChecked = await checkbox.isChecked();
    if (!isChecked) {
      await checkbox.check();
      await page.click('input[type="submit"]');
      await page.waitForTimeout(3000);
    }
  }

  // Navigate to loans page
  await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForTimeout(3000);
});

test('loan register page loads and shows loan summary table', async ({ page }) => {
  await page.waitForSelector('table', { timeout: 10000 });
  const title = await page.title();
  expect(title).toContain('Loan');
});

test('register a new loan via the entry form', async ({ page }) => {
  await page.click('text=Add New Loan');
  await page.waitForSelector('form', { timeout: 10000 });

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

  await page.click('input[type="submit"][value="Register Loan"]');
  await page.waitForTimeout(2000);

  const notification = await page.locator('.msg_ok, .notification, .alert-success').first();
  await expect(notification).toBeVisible({ timeout: 5000 });
});

test('register a $40,000 / 5 years / 1.9% loan via the entry form', async ({ page }) => {
  await page.click('text=Add New Loan');
  await page.waitForSelector('form', { timeout: 10000 });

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

  await page.click('input[type="submit"][value="Register Loan"]');
  await page.waitForTimeout(2000);

  const notification = await page.locator('.msg_ok, .notification, .alert-success').first();
  await expect(notification).toBeVisible({ timeout: 5000 });

  const viewLink = page.locator('a:has-text("View")').first();
  if (await viewLink.count() > 0) {
    await viewLink.click();
    await page.waitForSelector('table', { timeout: 10000 });
    const rows = page.locator('table tr');
    const rowCount = await rows.count();
    expect(rowCount).toBeGreaterThan(1);
  }
});

test('view amortization schedule for a loan', async ({ page }) => {
  await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForSelector('table', { timeout: 10000 });

  const loanLink = page.locator('a:has-text("View")').first();
  if (await loanLink.count() > 0) {
    await loanLink.click();
    await page.waitForSelector('h3', { timeout: 10000 });
    await expect(page.locator('h3')).toContainText('Amortization Schedule');
  }
});

test('record an extra payment event', async ({ page }) => {
  await page.goto('/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForSelector('table', { timeout: 10000 });

  const loanLink = page.locator('a:has-text("View")').first();
  if (await loanLink.count() > 0) {
    await loanLink.click();
    await page.waitForSelector('h3', { timeout: 10000 });

    await page.fill('input[name="extra_payment_date"]', '2026-06-01');
    await page.fill('input[name="extra_payment_amount"]', '500.00');
    await page.fill('input[name="extra_payment_notes"]', 'Test extra payment');
    await page.click('input[name="extra_payment_loan_id"]');

    await page.click('input[name="extra_payment_"]');
    await page.waitForTimeout(2000);

    const notification = await page.locator('.msg_ok, .notification, .alert-success').first();
    await expect(notification).toBeVisible({ timeout: 5000 });
  }
});

test('record a rate change event', async ({ page }) => {
  await page.goto('/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForSelector('table', { timeout: 10000 });

  const loanLink = page.locator('a:has-text("View")').first();
  if (await loanLink.count() > 0) {
    await loanLink.click();
    await page.waitForSelector('h3', { timeout: 10000 });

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
  await page.goto('/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForSelector('table', { timeout: 10000 });

  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.click('input[name="export_loans_csv"]'),
  ]);

  const downloadPath = await download.path();
  expect(downloadPath).toBeTruthy();
});
