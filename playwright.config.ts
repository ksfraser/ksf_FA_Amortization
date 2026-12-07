import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: './tests',
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  workers: process.env.CI ? 1 : undefined,
  reporter: 'html',
  use: {
    baseURL: 'http://localhost:8090',
    trace: 'on-first-retry',
  },
  projects: [
    {
      name: 'chromium',
      use: {
        ...devices['Desktop Chrome'],
        // Use system Chromium
        executablePath: '/usr/bin/chromium',
      },
    },
  ],
  webServer: {
    // FA is already running on 8090, no web server needed
    command: '',
    port: 8090,
    reuseExistingServer: !process.env.CI,
  },
});
