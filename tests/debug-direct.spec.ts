import { test, expect } from '@playwright/test';

test('test amortization page directly', async ({ page }) => {
  // Try direct navigation without login
  await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForTimeout(3000);
  
  console.log('URL:', page.url());
  console.log('Title:', await page.title());
  
  const content = await page.content();
  console.log('Content length:', content.length);
  
  await page.waitForTimeout(5000);
});
