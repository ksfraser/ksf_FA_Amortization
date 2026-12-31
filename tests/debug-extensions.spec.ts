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

  // List all checkboxes on the page
  const checkboxes = await page.locator('input[type="checkbox"]').all();
  console.log('Checkbox count:', checkboxes.length);

  for (let i = 0; i < checkboxes.length; i++) {
    const cb = checkboxes[i];
    const name = await cb.getAttribute('name');
    const val = await cb.getAttribute('value');
    const isChecked = await cb.isChecked();
    console.log(`Checkbox ${i}: name=${name}, value=${val}, checked=${isChecked}`);
  }

  await page.waitForTimeout(5000);
});
