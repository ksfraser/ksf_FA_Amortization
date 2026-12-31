import { test, expect } from '@playwright/test';

test('activate amortization module', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  console.log('After login URL:', page.url());
  console.log('After login Title:', await page.title());

  // Navigate to modules page - try common FA URLs
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  console.log('After navigate URL:', page.url());
  console.log('After navigate Title:', await page.title());

  const content = await page.content();
  console.log('Content length:', content.length);
  console.log('Contains Amortization:', content.includes('Amortization'));

  await page.waitForTimeout(5000);
});
