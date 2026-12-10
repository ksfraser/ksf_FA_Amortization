import { test, expect } from '@playwright/test';

test.use({
  screenshot: 'only-on-failure',
  video: 'retain-on-failure',
});

test('activate amortization module', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  console.log('After login URL:', page.url());

  // Navigate to extensions page
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  console.log('Extensions page URL:', page.url());

  // Check if ksf_FA_Amortization is in the page
  const pageContent = await page.content();
  console.log('Contains ksf_FA_Amortization:', pageContent.includes('ksf_FA_Amortization'));

  // Find all checkboxes
  const checkboxes = await page.locator('input[type="checkbox"]').all();
  console.log('Checkbox count:', checkboxes.length);
  for (const cb of checkboxes) {
    const name = await cb.getAttribute('name');
    const checked = await cb.isChecked();
    console.log(`Checkbox: name=${name}, checked=${checked}`);
  }

  // Find all input elements
  const inputs = await page.locator('input').all();
  console.log('Total inputs:', allInputs.length);
  for (const inp of allInputs) {
    const name = await inp.getAttribute('name');
    const type = await inp.getAttribute('type');
    const value = await inp.getAttribute('value');
    console.log(`Input: name=${name}, type=${type}, value=${value}`);
  }

  await page.waitForTimeout(5000);
});
