import { test, expect } from '@playwright/test';

test('simple login test', async ({ page }) => {
  await page.goto('http://192.168.1.88:8090/');
  console.log('URL:', page.url());
  console.log('Title:', await page.title());
  
  // Check what inputs exist
  const inputs = await page.locator('input').all();
  console.log('Input count:', await inputs.count());
  for (const input of inputs) {
    const name = await input.getAttribute('name');
    const type = await input.getAttribute('type');
    console.log(`Input: name=${name}, type=${type}`);
  }
  
  await page.waitForTimeout(3000);
});
