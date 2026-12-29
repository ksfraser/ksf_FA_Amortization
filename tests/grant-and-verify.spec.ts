import { test, expect } from '@playwright/test';

test('grant amortization access and verify loans page', async ({ page }) => {
  // --- Login ---
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);
  console.log('Logged in, URL:', page.url());

  // --- Go to Security Roles ---
  await page.goto('http://192.168.1.88:8090/admin/security_roles.php');
  await page.waitForTimeout(3000);
  console.log('Security roles URL:', page.url());

  const content = await page.content();
  console.log('Page contains Amortization:', content.includes('Amortization'));

  // --- Dump all section checkboxes with their row text ---
  const sectionBoxes = await page.locator('input[type="checkbox"][name^="Section"]').all();
  console.log('Section checkboxes:', sectionBoxes.length);

  let amortSectionIndex = -1;
  let amortSectionVal = '';
  for (let i = 0; i < sectionBoxes.length; i++) {
    const cb = sectionBoxes[i];
    const name = await cb.getAttribute('name');
    const val = await cb.getAttribute('value');
    // Get the full row text containing this checkbox
    const row = cb.locator('xpath=ancestor::tr');
    let rowText = '';
    try { rowText = await row.innerText(); } catch {}
    console.log(`Section ${i}: ${name}=${val} row="${rowText.trim().substring(0, 100)}"`);
    if (rowText.toLowerCase().includes('amort')) {
      amortSectionIndex = i;
      amortSectionVal = val;
      console.log(`  >>> FOUND AMORTIZATION SECTION at index ${i}`);
    }
  }

  if (amortSectionIndex >= 0) {
    const cb = sectionBoxes[amortSectionIndex];
    if (!(await cb.isChecked())) {
      await cb.check();
      console.log(`Checked section ${amortSectionVal}`);
    }
    // Wait for areas to appear via AJAX
    await page.waitForTimeout(3000);
  } else {
    console.log('No Amortization section found by row text');
  }

  // --- Dump all area checkboxes ---
  const areaBoxes = await page.locator('input[type="checkbox"][name^="Area"]').all();
  console.log('Area checkboxes:', areaBoxes.length);

  let amortAreaCount = 0;
  for (let i = 0; i < areaBoxes.length; i++) {
    const cb = areaBoxes[i];
    const name = await cb.getAttribute('name');
    const val = await cb.getAttribute('value');
    const row = cb.locator('xpath=ancestor::tr');
    let rowText = '';
    try { rowText = await row.innerText(); } catch {}
    if (rowText.toLowerCase().includes('amort') || rowText.toLowerCase().includes('loan')) {
      console.log(`Area ${i}: ${name}=${val} row="${rowText.trim().substring(0, 100)}" checked=${await cb.isChecked()}`);
      amortAreaCount++;
      if (!(await cb.isChecked())) {
        await cb.check();
        console.log(`  >>> Checked area ${val}`);
      }
    }
  }

  // --- Save ---
  const saveBtn = page.locator('input[type="submit"][name="addupdate"]');
  if (await saveBtn.count() > 0) {
    await saveBtn.first().click();
    console.log('Clicked Save (addupdate)');
    await page.waitForTimeout(3000);
  } else {
    console.log('No addupdate button found');
  }

  await page.waitForTimeout(3000);

  // --- Navigate to loans page ---
  await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForTimeout(3000);
  console.log('\\nLoans page URL:', page.url());
  console.log('Loans page title:', await page.title());
  const bodyText = await page.locator('body').innerText();
  console.log('Body contains access denied:', bodyText.includes('do not permit') || bodyText.includes('Security settings'));
  console.log('Body contains Loan:', bodyText.includes('Loan'));
  console.log('Body preview:', bodyText.substring(0, 500));
});
