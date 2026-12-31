import { test, expect } from '@playwright/test';

test('dump security roles page structure', async ({ page }) => {
  // Login
  await page.goto('http://192.168.1.88:8090/');
  await page.fill('input[name="user_name_entry_field"]', 'admin');
  await page.fill('input[name="password"]', 'admin');
  await page.click('input[type="submit"]');
  await page.waitForTimeout(3000);

  // Go to Security Roles
  await page.goto('http://192.168.1.88:8090/admin/security_roles.php');
  await page.waitForTimeout(3000);

  // Get all text content
  const bodyText = await page.locator('body').innerText();
  console.log('=== BODY TEXT (first 3000 chars) ===');
  console.log(bodyText.substring(0, 3000));
  
  // Find all form inputs with their surrounding context
  const allInputs = await page.locator('input').all();
  console.log('\n=== ALL INPUTS ===');
  for (const inp of allInputs) {
    const name = await inp.getAttribute('name');
    const type = await inp.getAttribute('type');
    const val = await inp.getAttribute('value');
    const checked = await inp.isChecked();
    if (name) {
      console.log(`input: name=${name}, type=${type}, val=${val}, checked=${checked}`);
    }
  }

  // Look for role selector
  const selects = await page.locator('select').all();
  console.log('\n=== SELECTS ===');
  for (const sel of selects) {
    const name = await sel.getAttribute('name');
    console.log(`select: name=${name}`);
    const options = await sel.locator('option').all();
    for (const opt of options) {
      const text = await opt.innerText();
      const val = await opt.getAttribute('value');
      console.log(`  option: val=${val}, text="${text.trim().substring(0, 60)}"`);
    }
  }

  await page.waitForTimeout(5000);
});
