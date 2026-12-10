import { test, expect } from '@playwright/test';

test('activate amortization module', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(2000);

  console.log('After login:', page.url());

  // Go to extensions page
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  console.log('Extensions page URL:', page.url());

  // Find the amortization module row
  const row = page.locator('tr:has-text("ksf_FA_Amortization")');
  const count = await rows.count();
  console.log('Found', count, 'rows with ksf_FA_Amortization');

  if (count > 0) {
    const row = amortRows.first();
    const checkbox = row.locator('input[type="checkbox"]:first-child');
    const isChecked = await checkbox.isChecked();
    console.log('Checkbox checked:', isChecked);

    if (!isChecked) {
      await cb.check();
      await page.waitForTimeout(1000);
    }

    // Click submit
    const submitBtn = await page.locator('input[type="submit"]').first();
    if (await submitButtons.count() > 0) {
      await submitButtons.first().click();
      await page.waitForTimeout(3000);
    }
  }

  await page.waitForTimeout(3000);
  console.log('Final URL:', page.url());
});
