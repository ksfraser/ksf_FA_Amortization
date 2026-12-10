import { Page } from '@playwright/test';

/**
 * Activate a FrontAccounting module via the Extensions page.
 * 
 * @param page - Playwright Page object
 * @param modulePackage - The module package name (e.g., 'ksf_FA_Amortization')
 * @param moduleName - Human-readable module name (e.g., 'ksf_FA_Amortization')
 */
export async function activateModule(page: Page, modulePackage: string, moduleName?: string) {
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(2000);

  // Find the row containing our module package name
  const moduleRow = page.locator('tr').filter({ hasText: modulePackage });
  const count = await moduleRow.count();
  
  if (count === 0) {
    throw new Error(`Module ${modulePackage} not found in extensions list`);
  }

  // Check if already active
  const checkbox = page.locator('input[type="checkbox"]').first();
  const isChecked = await checkbox.isChecked();
  
  if (!isChecked) {
    await checkbox.check();
    await page.click('input[type="submit"]');
    await page.waitForTimeout(3000);
  }

  console.log(`Module ${modulePackage} activated: ${isChecked ? 'already active' : 'just activated'}`);
}

/**
 * Deactivate a FrontAccounting module via the Extensions page.
 */
export async function deactivateModule(page: Page, modulePackage: string) {
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(2000);

  const moduleRow = page.locator('tr').filter({ hasText: modulePackage });
  const count = await moduleRow.count();
  
  if (count === 0) {
    console.log(`Module ${modulePackage} not found - may already be deactivated`);
    return;
  }

  const checkbox = moduleRow.locator('input[type="checkbox"]').first();
  const isChecked = await checkbox.isChecked();
  
  if (isChecked) {
    await checkbox.uncheck();
    await page.click('input[type="submit"]');
    await page.waitForTimeout(3000);
  }

  console.log(`Module ${modulePackage} deactivated: ${isChecked ? 'just deactivated' : 'already inactive'}`);
}

/**
 * Check if a module is active via the Extensions page.
 */
export async function isModuleActive(page: Page, modulePackage: string): Promise<boolean> {
  await page.goto('http://192.168.1.88:8090/admin/inst_module.php');
  await page.waitForTimeout(2000);

  const moduleRow = page.locator('tr').filter({ hasText: modulePackage });
  const count = await moduleRow.count();
  
  if (count === 0) {
    return false;
  }

  const checkbox = moduleRow.locator('input[type="checkbox"]').first();
  return await checkbox.isChecked();
}
