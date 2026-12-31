import { test, expect } from '@playwright/test';

test('simple google test', async ({ page }) => {
  await page.goto('http://google.com');
  await expect(page).toHaveTitle(/Google/);
});
