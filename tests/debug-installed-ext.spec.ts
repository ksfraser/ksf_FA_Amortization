import { test, expect } from '@playwright/test';

test('check installed extensions and trace module error', async ({ page }) => {
  // --- Login ---
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // --- Go to extensions page ---
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(3000);

  const content = await page.content();
  
  // List all extension rows
  const rows = await page.locator('tr').all();
  console.log('Total rows:', rows.length);
  for (let i = 0; i < rows.length; i++) {
    const row = rows[i];
    const text = await row.innerText();
    if (text.includes('ksf_') || text.includes('ksf_FA_')) {
      console.log(`Row ${i}: ${text.substring(0, 200)}`);
      // Check for checkboxes
      const cbs = await row.locator('input[type="checkbox"]').all();
      for (let j = 0; j < cbs.length; j++) {
        const cb = cbs[j];
        const name = await cb.getAttribute('name');
        const val = await cb.getAttribute('value');
        const checked = await cb.isChecked();
        console.log(`  Checkbox ${j}: name=${name}, val=${val}, checked=${checked}`);
      }
    }
  }

  await page.waitForTimeout(5000);
});
