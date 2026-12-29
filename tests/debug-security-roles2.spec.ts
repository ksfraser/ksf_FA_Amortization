import { test, expect } from '@playwright/test';

test('debug security roles full', async ({ page }) => {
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
  console.log('Contains ksf_FA_Amortization:', content.includes('ksf_FA_Amortization'));

  // List ALL inputs
  const allInputs = await page.locator('input').all();
  console.log('Total inputs:', allInputs.length);
  
  const sectionInputs: any[] = [];
  const areaInputs: any[] = [];
  
  for (const inp of allInputs) {
    const name = await inp.getAttribute('name');
    const type = await inp.getAttribute('type');
    const val = await inp.getAttribute('value');
    if (name && name.startsWith('Section')) {
      sectionInputs.push({ el: inp, name, val });
    }
    if (name && name.startsWith('Area')) {
      areaInputs.push({ el: inp, name, val });
    }
  }

  console.log('Section inputs:', sectionInputs.length);
  console.log('Area inputs:', areaInputs.length);

  // Find Amortization-related section (extid-based code for SS=202<<8)
  // Runtime section = (extid << 16) | (100 << 8). We need to find which extid.
  // SS_ksf_FA_Amortization = 202 << 8 = 51712, but that's just the declaration.
  // The section code in the UI is (extid << 16) | (100 << 8)
  
  // Look for any section with "Amortization" in its label
  for (const si of sectionInputs) {
    const labelEl = si.el.locator('xpath=..');
    const label = await labelEl.innerText();
    if (label.toLowerCase().includes('amort')) {
      console.log(`AMORTIZATION SECTION: name=${si.name}, val=${si.val}, checked=${await si.el.isChecked()}, label=${label.substring(0, 100)}`);
    }
  }

  // Look for area with AMORTIZATION in label
  for (const ai of areaInputs) {
    const labelEl = ai.el.locator('xpath=..');
    const label = await labelEl.innerText();
    if (label.toLowerCase().includes('amort')) {
      console.log(`AMORTIZATION AREA: name=${ai.name}, val=${ai.val}, checked=${await ai.el.isChecked()}, label=${label.substring(0, 100)}`);
    }
  }

  // Also show all area inputs near Amortization section
  console.log('\\nAll area inputs:');
  for (const ai of areaInputs) {
    const labelEl = ai.el.locator('xpath=..');
    const label = await labelEl.innerText();
    const checked = await ai.el.isChecked();
    console.log(`  ${ai.name}=${ai.val} checked=${checked} label="${label.substring(0, 60)}"`);
  }

  await page.waitForTimeout(5000);
});
