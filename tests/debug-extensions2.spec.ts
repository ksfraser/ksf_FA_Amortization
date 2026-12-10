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

  console.log('URL:', page.url());
  console.log('Title:', await page.title());

  // List all checkboxes
  const checkboxes = await page.locator('input[type="checkbox"]').all();
  console.log('Checkbox count:', checkboxes.length);

  for (let i = 0; i < checkboxes.length; i++) {
    const cb = checkboxes[i];
    const name = await cb.getAttribute('name');
    const checked = await cb.isChecked();
    console.log(`Checkbox ${i}: name=${name}, checked=${checked}`);
  }

  await page.waitForTimeout(5000);
});
