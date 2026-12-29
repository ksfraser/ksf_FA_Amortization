import { test, expect } from '@playwright/test';

test('grant amortization section and areas via UI', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Go to security roles page
  await page.goto('http://192.168.1.88:8090/admin/security_roles.php');
  await page.waitForTimeout(3000);

  const content = await page.content();
  console.log('Contains Amortization:', content.includes('Amortization'));

  // Find all section checkboxes - use locator directly with nth
  const sectionLocator = page.locator('input[type="checkbox"][name^="Section"]');
  const sectionCount = await sectionLocator.count();
  console.log('Section checkboxes:', sectionCount);

  let amortSectionFound = false;
  for (let i = 0; i < sectionCount; i++) {
    const cb = sectionLocator.nth(i);
    const name = await cb.getAttribute('name');
    const val = await cb.getAttribute('value');
    const parent = cb.locator('xpath=..');
    let label = '';
    try { label = await parent.innerText(); } catch {}

    if (label.toLowerCase().includes('amort')) {
      console.log(`FOUND Amortization Section: ${name}=${val} label="${label.trim().substring(0, 100)}"`);
      amortSectionFound = true;
      if (!(await cb.isChecked())) {
        await cb.check();
        console.log('  -> Checked the Amortization Section');
      }
    }
  }

  if (!amortSectionFound) {
    console.log('No Amortization section found by label. Showing all sections:');
    for (let i = 0; i < sectionCount; i++) {
      const cb = sectionLocator.nth(i);
      const name = await cb.getAttribute('name');
      const val = await cb.getAttribute('value');
      const parent = cb.locator('xpath=..');
      let label = '';
      try { label = await parent.innerText(); } catch {}
      console.log(`  ${name}=${val} label="${label.trim().substring(0, 60)}"`);
    }
  }

  // Wait for areas to appear after checking section (AJAX reload)
  await page.waitForTimeout(3000);

  // Find all area checkboxes
  const areaLocator = page.locator('input[type="checkbox"][name^="Area"]');
  const areaCount = await areaLocator.count();
  console.log('\nArea checkboxes:', areaCount);

  let amortAreaCount = 0;
  for (let i = 0; i < areaCount; i++) {
    const cb = areaLocator.nth(i);
    const name = await cb.getAttribute('name');
    const val = await cb.getAttribute('value');
    const parent = cb.locator('xpath=..');
    let label = '';
    try { label = await parent.innerText(); } catch {}

    if (label.toLowerCase().includes('amort') || label.toLowerCase().includes('loan')) {
      console.log(`FOUND Amortization Area: ${name}=${val} label="${label.trim().substring(0, 100)}" checked=${await cb.isChecked()}`);
      amortAreaCount++;
      if (!(await cb.isChecked())) {
        await cb.check();
        console.log('  -> Checked the Amortization Area');
      }
    }
  }

  if (amortAreaCount === 0 && amortSectionFound) {
    console.log('No Amortization areas visible after checking section - may need page reload');
  }

  // Save - look for addupdate button
  const saveBtn = page.locator('input[type="submit"][name="addupdate"]');
  if (await saveBtn.count() > 0) {
    await saveBtn.first().click();
    console.log('\nClicked Save (addupdate)');
    await page.waitForTimeout(3000);
  } else {
    console.log('\nNo addupdate button found');
  }

  await page.waitForTimeout(5000);

  // Navigate to loans page
  await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  await page.waitForTimeout(3000);
  console.log('\nLoans page URL:', page.url());
  console.log('Loans page title:', await page.title());
  const bodyText = await page.locator('body').innerText();
  console.log('Body contains access denied:', bodyText.includes('do not permit') || bodyText.includes('Security settings'));
  console.log('Body contains Loan:', bodyText.includes('Loan'));
  console.log('Body preview:', bodyText.substring(0, 300));
});
