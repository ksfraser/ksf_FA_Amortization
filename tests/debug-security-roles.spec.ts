import { test, expect } from '@playwright/test';

test('debug security roles', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Go to security roles page
  await page.goto('http://192.168.1.88:8090/admin/security_roles.php');
  await page.waitForTimeout(3000);

  console.log('URL:', page.url());
  console.log('Title:', await page.title());

  // Check if Amortization appears anywhere
  const content = await page.content();
  console.log('Contains Amortization:', content.includes('Amortization'));
  console.log('Contains ksf_FA_Amortization:', content.includes('ksf_FA_Amortization'));
  console.log('Contains SA_AMORTIZATION:', content.includes('SA_AMORTIZATION'));

  // List all checkboxes
  const checkboxes = await page.locator('input[type="checkbox"]').all();
  console.log('Total checkboxes:', checkboxes.length);
  for (let i = 0; i < checkboxes.length; i++) {
    const cb = checkboxes[i];
    const name = await cb.getAttribute('name');
    const val = await cb.getAttribute('value');
    const isChecked = await cb.isChecked();
    console.log(`Checkbox ${i}: name=${name}, value=${val}, checked=${isChecked}`);
  }

  // Look for section/area related inputs
  const sectionInputs = await page.locator("input[name^='Section']").all();
  console.log('Section inputs:', sectionInputs.length);
  for (let i = 0; i < sectionInputs.length; i++) {
    const inp = sectionInputs.nth(i);
    const val = await inp.getAttribute('value');
    const isChecked = await inp.isChecked();
    const label = await inp.locator('xpath=..').innerText();
    console.log(`Section ${i}: value=${val}, checked=${isChecked}, label=${label.substring(0, 80)}`);
  }

  const areaInputs = await page.locator("input[name^='Area']").all();
  console.log('Area inputs:', areaInputs.length);
  for (let i = 0; i < areaInputs.length; i++) {
    const inp = areaInputs.nth(i);
    const val = await inp.getAttribute('value');
    const isChecked = await inp.isChecked();
    const label = await inp.locator('xpath=..').innerText();
    console.log(`Area ${i}: value=${val}, checked=${isChecked}, label=${label.substring(0, 80)}`);
  }

  await page.waitForTimeout(5000);
});
