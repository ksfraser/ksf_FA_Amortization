import { test, expect } from '@playwright/test';

test('activate amortization module', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Navigate to extensions page
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  console.log('URL:', page.url());
  console.log('Title:', await page.title());

  const content = await page.content();
  console.log('Contains ksf_FA_Amortization:', content.includes('ksf_FA_Amortization'));

  // List all checkboxes
  const checkboxes = await page.locator('input[type="checkbox"]').all();
  console.log('Checkbox count:', checkboxes.length);
  
  for (const cb of checkboxes) {
    const name = await cb.getAttribute('name');
    const checked = await cb.isChecked();
    console.log(`Checkbox: name=${name}, checked=${checked}`);
  }

  // Find amortization rows
  const rows = await page.locator('tr:has-text("ksf_FA_Amortization")').all();
  console.log('Amortization rows count:', rows.length);

  if (rows.length > 0) {
    const row = rows.first();
    const checkbox = row.locator('input[type="checkbox"]:first');
    const checked = await cb.isChecked();
    console.log('Amortization row checkbox:', name, checked);
    
    if (!checked) {
      await cb.check();
    }
    
    // Click submit
    const submitButtons = await page.locator('input[type="submit"]').all();
    console.log('Submit buttons:', submitButtons.length);
    if (submitButtons.length > 0) {
      await submitButtons[0].click();
      await page.waitForTimeout(3000);
    }
  }

  await page.waitForTimeout(5000);
});
