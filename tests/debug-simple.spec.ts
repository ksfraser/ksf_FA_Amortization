import { test, expect } from '@playwright/test';

test.use({
  screenshot: 'only-on-failure',
  video: 'retain-on-failure',
});

test.beforeEach(async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Navigate directly to loans page
  await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForTimeout(3000);
});

test('loan register page loads', async ({ page }) => {
  // Wait for page content to load
  await page.waitForTimeout(2000);
  
  const title = await page.title();
  console.log('Page title:', title);
  console.log('Current URL:', page.url());
  
  const content = await page.content();
  console.log('Content length:', content.length);
  
  // Check for any table
  const tableCount = await page.locator('table').count();
  console.log('Table count:', tableCount);
  
  await page.waitForTimeout(5000);
});
