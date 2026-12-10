import { test, expect } from '@playwright/test';

test('simple extensions page load', async ({ page }) => {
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
  console.log('Content length:', (await page.content()).length);

  await page.waitForTimeout(5000);
});
