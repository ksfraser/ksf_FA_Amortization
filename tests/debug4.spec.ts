import { test, expect } from '@playwright/test';

test.use({
  screenshot: 'only-on-failure',
  video: 'retain-on-failure',
});

test('full amortization workflow', async ({ page }) => {
  // Step 1: Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Step 2: Activate the amortization module
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(2000);

  // Find and click activate for ksf_FA_Amortization
  const amortizationRow = page.locator('tr:has-text("ksf_FA_Amortization")').first();
  if (await amortizationRow.count() > 0) {
    const activateCheckbox = amortizationRow.locator('input[type="checkbox"]').first();
    await activateCheckbox.check();
    await page.click('input[type="submit"]');
    await page.waitForTimeout(3000);
  }

  // Step 3: Navigate to loans page
  await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForTimeout(3000);

  console.log('URL:', page.url());
  console.log('Title:', await page.title());

  // Check if page loaded
  const tables = await page.locator('table').count();
  console.log('Table count:', tables);

  await page.waitForTimeout(5000);
});
