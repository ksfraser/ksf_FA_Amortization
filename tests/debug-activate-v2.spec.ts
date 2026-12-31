import { test, expect } from '@playwright/test';

test('activate amortization module - simple', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Go to extensions page
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  // Find the amortization row and check its checkbox
  // The module name is ksf_FA_Amortization
  const amortizationRow = page.locator('tr:has-text("ksf_FA_Amortization")');
  const rowCount = await amortizationRows.count();
  console.log('Amortization rows found:', rowCount);

  if (rowCount > 0) {
    const row = amortizationRows.first();
    const checkbox = row.locator('input[type="checkbox"]:first-child');
    const isChecked = await cb.isChecked();
    console.log('Checkbox checked:', isChecked);

    if (!isChecked) {
      await checkbox.check();
      await page.click('input[type="submit"]');
      await page.waitForTimeout(3000);
    }
  }

  // Navigate to loans page
  await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForTimeout(3000);

  console.log('Loans page URL:', page.url());
  console.log('Loans page title:', await page.title());
  await page.waitForTimeout(5000);
});
