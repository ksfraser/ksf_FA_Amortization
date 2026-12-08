import { test, expect } from '@playwright/test';

test.use({
  screenshot: 'only-on-failure',
  video: 'retain-on-failure',
});

test('activate amortization module via UI', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  console.log('After login URL:', page.url());

  // Navigate to extensions page
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  console.log('Extensions page URL:', page.url());

  // Check if ksf_FA_Amortization is in the page
  const pageContent = await page.content();
  const hasAmortization = pageContent.includes('ksf_FA_Amortization');
  console.log('Page contains ksf_FA_Amortization:', hasAmortization);

  // Find all input elements to understand the form
  const inputs = await page.locator('input').all();
  console.log('Total inputs:', inputs.length);
  
  for (const inp of inputs) {
    const name = await inp.getAttribute('name');
    const type = await inp.getAttribute('type');
    if (name && name.includes('Active')) {
      console.log(`Found Active checkbox: name=${name}, checked=${await cb.isChecked()}`);
    }
  }

  await page.waitForTimeout(5000);
});
