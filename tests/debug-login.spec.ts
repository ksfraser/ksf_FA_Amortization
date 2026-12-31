import { test, expect } from '@playwright/test';

test('login and navigate to amortization', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.waitForTimeout(2000);
  
  // List all input elements
  const inputs = await page.locator('input').all();
  console.log('Input count:', inputs.length);
  for (const inp of inputs) {
    const name = await inp.getAttribute('name');
    const type = await inp.getAttribute('type');
    const value = await inp.getAttribute('value');
    console.log(`Input: name="${name}", type="${type}", value="${value}"`);
  }
  
  await page.waitForTimeout(5000);
});
