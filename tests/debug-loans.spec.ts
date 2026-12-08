import { test, expect } from '@playwright/test';

test('debug loans page', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Navigate to loans page
  await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForTimeout(5000);

  console.log('URL:', page.url());
  console.log('Title:', await page.title());

  const content = await page.content();
  console.log('Content length:', content.length);
  console.log('Content preview:', content.substring(0, 1000));

  // Check what's on the page
  const bodyText = await page.locator('body').textContent();
  console.log('Body text preview:', bodyText.substring(0, 500));

  await page.waitForTimeout(5000);
});
