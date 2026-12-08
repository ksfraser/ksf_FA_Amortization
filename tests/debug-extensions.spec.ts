import { test, expect } from '@playwright/test';

test('inspect extensions page', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Go to extensions page
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  // Get page content
  const content = await page.content();
  console.log('Content length:', content.length);
  console.log('Content preview:', content.substring(0, 2000));

  // Find all checkboxes
  const checkboxes = await page.locator('input[type="checkbox"]').all();
  console.log('Checkbox count:', checkboxes.length);
  for (const cb of checkboxes) {
    const name = await cb.getAttribute('name');
    const isChecked = await cb.isChecked();
    console.log(`Checkbox: name=${name}, checked=${isChecked}`);
  }

  await page.waitForTimeout(5000);
});
