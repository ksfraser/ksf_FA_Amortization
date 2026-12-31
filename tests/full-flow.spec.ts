import { test, expect } from '@playwright/test';

test('full flow: login, activate, click loans menu', async ({ page }) => {
  // --- Login ---
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);
  console.log('Logged in');

  // --- Go to extensions and activate ---
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  const amortizationRows = page.locator('tr:has-text("ksf_FA_Amortization")');
  if (await amortizationRows.count() > 0) {
    const checkbox = amortizationRows.first().locator('input[type="checkbox"]');
    const isChecked = await checkbox.isChecked();
    if (!isChecked) {
      await checkbox.check();
      await page.click('input[type="submit"]');
      await page.waitForTimeout(3000);
      console.log('Activated amortization module');
    }
  }

  // --- Go back to home and click Loans menu ---
  await page.goto('http://192.168.1.88:8090/');
  await page.waitForTimeout(3000);

  const loansLinks = page.locator('a:has-text("Loans")');
  console.log('Loans links:', await loansLinks.count());
  for (let i = 0; i < await loansLinks.count(); i++) {
    const el = loansLinks.nth(i);
    console.log(`  Loans link ${i}: visible=${await el.isVisible()}, disabled=${await el.isDisabled()}, href=${await el.getAttribute('href')}`);
  }

  // Click the first visible Loans link
  if (await loansLinks.count() > 0) {
    await loansLinks.first().click();
    await page.waitForTimeout(5000);
    console.log('After click URL:', page.url());
    console.log('After click title:', await page.title());
    const bodyText = await page.locator('body').innerText();
    console.log('Body contains access denied:', bodyText.includes('do not permit') || bodyText.includes('Security settings'));
    console.log('Body contains Loan:', bodyText.includes('Loan'));
    console.log('Body preview:', bodyText.substring(0, 500));
    
    // Check for any error messages
    const errorMsg = await page.locator('.msg_error, .error, .alert-danger').first();
    if (await errorMsg.count() > 0) {
      console.log('Error message:', await errorMsg.innerText());
    }
  }

  await page.waitForTimeout(5000);
});
