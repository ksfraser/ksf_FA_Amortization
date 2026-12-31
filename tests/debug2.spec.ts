import { test, expect } from '@playwright/test';

test('debug amortization page', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  console.log('After login URL:', page.url());
  console.log('After login Title:', await page.title());

  // Navigate to amortization
  await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForTimeout(3000);

  console.log('After navigate URL:', page.url());
  console.log('After navigate Title:', await page.title());

  // Get page content
  const content = await page.content();
  console.log('Content length:', content.length);
  console.log('Content preview:', content.substring(0, 1000));

  await page.waitForTimeout(5000);
});
