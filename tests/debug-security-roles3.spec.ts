import { test, expect } from '@playwright/test';

test('debug security roles full v2', async ({ page }) => {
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

  // List all checkbox inputs
  const allCheckboxes = await page.locator('input[type="checkbox"]').all();
  console.log('Total checkboxes:', allCheckboxes.length);

  for (const cb of allCheckboxes) {
    const name = await cb.getAttribute('name');
    const val = await cb.getAttribute('value');
    const checked = await cb.isChecked();
    if (!name || !val) continue;
    
    // Get parent label text
    const parent = cb.locator('xpath=..');
    let label = '';
    try { label = await parent.innerText(); } catch {}
    
    if (name.startsWith('Section') || name.startsWith('Area')) {
      const isAmort = label.toLowerCase().includes('amort') || name.includes('202') || 
        (name.startsWith('Section') && parseInt(val) > 3000000);
      console.log(`${name}=${val} checked=${checked} label="${label.substring(0, 80)}" ${isAmort ? '***AMORT***' : ''}`);
    }
  }

  await page.waitForTimeout(5000);
});
