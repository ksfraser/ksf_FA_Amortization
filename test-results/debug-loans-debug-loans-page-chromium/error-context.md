# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: debug-loans.spec.ts >> debug loans page
- Location: tests/debug-loans.spec.ts:3:1

# Error details

```
Test timeout of 30000ms exceeded.
```

```
Error: page.fill: Test timeout of 30000ms exceeded.
Call log:
  - waiting for locator('input[name="user_name_entry_field"]')

```

# Page snapshot

```yaml
- generic [active] [ref=e1]: "PARSE ERROR: Class 'ksfraser\\FrontAccounting\\Investments\\Utils\\ComposerDependencies' not found FILE: /var/www/html/modules/ksf_FA_Investments/hooks.php LINE: 5"
```

# Test source

```ts
  1  | import { test, expect } from '@playwright/test';
  2  | 
  3  | test('debug loans page', async ({ page }) => {
  4  |   // Login
  5  |   await page.goto('http://192.168.1.88:8090/');
> 6  |   await page.fill('input[name="user_name_entry_field"]', 'admin');
     |              ^ Error: page.fill: Test timeout of 30000ms exceeded.
  7  |   await page.fill('input[name="password"]', 'admin');
  8  |   await page.click('input[type="submit"]');
  9  |   await page.waitForTimeout(3000);
  10 | 
  11 |   console.log('After login URL:', page.url());
  12 |   console.log('After login Title:', await page.title());
  13 | 
  14 |   // Navigate to loans page
  15 |   await page.goto('http://192.168.1.88:8090/modules/ksf_FA_Amortization/index.php?view=loans');
  16 |   await page.waitForTimeout(3000);
  17 | 
  18 |   console.log('After navigate URL:', page.url());
  19 |   console.log('After navigate Title:', await page.title());
  20 | 
  21 |   // Get page content
  22 |   const content = await page.content();
  23 |   console.log('Content length:', content.length);
  24 |   console.log('Content preview:', content.substring(0, 500));
  25 | 
  26 |   // Check tables
  27 |   const tables = await page.locator('table').count();
  28 |   console.log('Table count:', tables);
  29 | 
  30 |   await page.waitForTimeout(5000);
  31 | });
  32 | 
```