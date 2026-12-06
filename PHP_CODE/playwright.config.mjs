import { defineConfig, devices } from '@playwright/test';

const baseURL = 'http://127.0.0.1:8187';

export default defineConfig({
    testDir: './tests/Browser',
    workers: 1,
    outputDir: './test-results/browser',
    reporter: [['list'], ['junit', { outputFile: './test-results/browser-junit.xml' }]],
    use: { baseURL, trace: 'retain-on-failure', screenshot: 'only-on-failure' },
    webServer: {
        command: 'php artisan serve --env=testing --host=127.0.0.1 --port=8187 --no-reload',
        url: `${baseURL}/login`,
        env: { APP_ENV: 'testing', APP_URL: baseURL, SESSION_DRIVER: 'file' },
        reuseExistingServer: false,
    },
    projects: [
        { name: 'chromium', use: devices['Desktop Chrome'] },
        { name: 'firefox', use: devices['Desktop Firefox'] },
        { name: 'webkit-mobile', use: devices['iPhone 13'] },
    ],
});
