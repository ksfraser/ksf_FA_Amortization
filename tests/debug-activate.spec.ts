import { test, expect } from '@playwright/test';

test.use({
  screenshot: 'only-on-failure',
  video: 'retain-on-failure',
});

test.beforeEach(async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  console.log('After login URL:', page.url());
});

test('activate amortization module', async ({ page }) => {
  // Go to extensions page
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  console.log('Extensions page URL:', page.url());

  // Check if amortization module is listed
  const pageContent = await page.content();
  const hasAmortization = pageContent.includes('ksf_FA_Amortization');
  console.log('Page contains Amortization:', hasAmortization);

  if (hasAmortization) {
    // Check if it's already active
    const rows = page.locator('tr:has-text("ksf_FA_Amortization")');
    const rowCount = await rows.count();
    console.log('Amortization rows found:', rowCount);

    if (rowCount > 0) {
      const row = rows.first();
      const isChecked = await page.locator('input[name="Active*"]').first().isChecked();
      console.log('Checkbox checked:', isChecked);

      if (!isChecked) {
        await page.locator('input[name="Active*"]').first().check();
        await page.click('input[type="submit"]');
        await page.waitForTimeout(3000);
      }
    }
  }

  await page.waitForTimeout(2000);
});
