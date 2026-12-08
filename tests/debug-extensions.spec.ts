import { test, expect } from '@playwright/test';

test('inspect extensions page inputs', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Go to extensions page
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  // Get all form inputs and buttons
  const allInputs = await page.locator('input').all();
  console.log('Total inputs:', allInputs.length);
  
  for (const inp of allInputs) {
    const name = await inp.getAttribute('name');
    const type = await inp.getAttribute('type');
    const value = await inp.getAttribute('value');
    const isChecked = await inp.isChecked();
    console.log(`Input: name=${name}, type=${type}, value=${value}, checked=${isChecked}`);
  }

  // Also check buttons
  const buttons = await page.locator('button').all();
  console.log('Button count:', buttons.length);
  for (const btn of buttons) {
    const text = await btn.textContent();
    console.log(`Button text: ${text}`);
  }

  await page.waitForTimeout(5000);
});
