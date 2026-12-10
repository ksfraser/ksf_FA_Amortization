import { test, expect } from '@playwright/test';

test('activate amortization module', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Go to extensions page
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(5000);

  console.log('URL:', page.url());
  console.log('Title:', await page.title());

  // List all checkboxes
  const checkboxes = await page.locator('input[type="checkbox"]').all();
  console.log('Checkbox count:', checkboxes.length);
  for (const cb of checkboxes) {
    const name = await cb.getAttribute('name');
    const checked = await cb.isChecked();
    console.log(`Checkbox: name=${name}, checked=${isChecked}`);
  }

  // Try to find amortization row
  const row = page.locator('tr:has-text("ksf_FA_Amortization")');
  if (await row.count() > 0) {
    const cb = row.locator('input[type="checkbox"]').first();
    const name = await cb.getAttribute('name');
    const checked = await cb.isChecked();
    console.log('Amortization row: name=${name}, checked=${checked}');
    
    if (!checked) {
      await cb.check();
      await page.waitForTimeout(1000);
    }
    
    // Click submit
    const submit = page.locator('input[type="submit"]').first();
    if (await submitButtons.count() > 0) {
      await submitButtons.first().click();
      await page.waitForTimeout(3000);
    }
  }

  await page.waitForTimeout(5000);
});
