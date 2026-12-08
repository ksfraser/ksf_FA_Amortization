import { test, expect } from '@playwright/test';

test.use({
  screenshot: 'only-on-failure',
  video: 'retain-on-failure',
});

test('login and navigate to amortization', async ({ page }) => {
  // Navigate to FA login page
  await page.goto('http://192.168.1.88:8090/');
  await page.waitForTimeout(2000);

  // Fill login form
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  console.log('After login URL:', page.url());
  console.log('After login Title:', await page.title());

  // Navigate to amortization module
  await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForTimeout(3000);

  console.log('After nav URL:', page.url());
  console.log('After nav Title:', await page.title());

  // Check if page loaded
  const tables = await page.locator('table').count();
  console.log('Table count:', tables);

  await page.waitForTimeout(5000);
});
