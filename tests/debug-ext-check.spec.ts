import { test, expect } from '@playwright/test';

test('debug extensions page checkboxes', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Go to extensions page
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  // Dump all checkboxes
  const checkboxes = await page.locator('input[type="checkbox"]').all();
  console.log('Total checkboxes:', checkboxes.length);
  for (let i = 0; i < checkboxes.length; i++) {
    const cb = checkboxes[i];
    const name = await cb.getAttribute('name');
    const val = await cb.getAttribute('value');
    const isChecked = await cb.isChecked();
    console.log(`Checkbox ${i}: name=${name}, value=${val}, checked=${isChecked}`);
  }

  // Dump all rows containing amortization
  const amortizationRows = page.locator('tr:has-text("ksf_FA_Amortization")');
  console.log('Amortization rows:', await amortizationRows.count());
  for (let i = 0; i < await amortizationRows.count(); i++) {
    const row = amortizationRows.nth(i);
    const rowText = await row.innerText();
    console.log(`Row ${i}: ${rowText.substring(0, 200)}`);
    const cbs = await row.locator('input[type="checkbox"]').all();
    console.log(`  Checkboxes in row ${i}: ${cbs.length}`);
  }

  await page.waitForTimeout(5000);
});
