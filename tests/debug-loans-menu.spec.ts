import { test, expect } from '@playwright/test';

test('debug security roles and loans menu', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  console.log('=== After login, URL:', page.url());

  // Check if Loans menu item is visible in GL tab
  const loansLink = page.locator('a:has-text("Loans")');
  console.log('Loans links count:', await loansLink.count());
  for (let i = 0; i < await loansLink.count(); i++) {
    const el = loansLink.nth(i);
    console.log(`Loans link ${i}: visible=${await el.isVisible()}, disabled=${await el.isDisabled()}, class=${await el.getAttribute('class')}`);
  }

  // Go to extensions page and activate amortization
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  const amortizationRows = page.locator('tr:has-text("ksf_FA_Amortization")');
  console.log('Amortization rows:', await amortizationRows.count());
  if (await amortizationRows.count() > 0) {
    const checkbox = amortizationRows.first().locator('input[type="checkbox"]');
    const isChecked = await checkbox.isChecked();
    console.log('Amortization checkbox checked:', isChecked);
    if (!isChecked) {
      await checkbox.check();
      await page.click('input[type="submit"]');
      await page.waitForTimeout(3000);
      console.log('Activated amortization module');
    }
  }

  // Go back to home and check Loans menu
  await page.goto('http://192.168.1.88:8090/');
  await page.waitForTimeout(3000);

  const loansLinks2 = page.locator('a:has-text("Loans")');
  console.log('=== After activation, Loans links count:', await loansLinks2.count());
  for (let i = 0; i < await loansLinks2.count(); i++) {
    const el = loansLinks2.nth(i);
    console.log(`Loans link ${i}: visible=${await el.isVisible()}, disabled=${await el.isDisabled()}, class=${await el.getAttribute('class')}, href=${await el.getAttribute('href')}`);
  }

  // Try navigating directly to loans page
  await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForTimeout(3000);
  console.log('=== Direct loans page URL:', page.url());
  console.log('=== Direct loans page title:', await page.title());
  const bodyText = await page.locator('body').innerText();
  console.log('Body contains access denied:', bodyText.includes('do not permit') || bodyText.includes('security'));
  console.log('Body contains Loan:', bodyText.includes('Loan'));
  console.log('Body preview:', bodyText.substring(0, 500));
});
