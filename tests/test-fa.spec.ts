import { test, expect } from '@playwright/test';

test('test localhost:8090', async ({ page }) => {
  await page.goto('http://192.168.1.88:8090/');
  await page.waitForTimeout(5000);
  console.log('Title:', await page.title());
  console.log('URL:', page.url());
  await expect(page).toHaveTitle(/FrontAccounting/);
});
