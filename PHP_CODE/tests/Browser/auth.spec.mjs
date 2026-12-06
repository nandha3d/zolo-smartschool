import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

test('ZQ-02-03 login rejects an invalid school and admits a fixture school admin', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));

    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await page.locator('#email').fill('admin@testa.local');
    await page.locator('#password').fill('TestPass!2026');
    await page.locator('#school_code').fill('INVALID-SCHOOL');
    await page.locator('#login_btn').click();
    await expect(page.getByText('Invalid school identifier.')).toBeVisible();
    await expect(page.locator('#email')).toHaveValue('admin@testa.local');
    await expect(page.locator('#password')).toHaveValue('');

    await page.locator('#school_code').fill('TESTA001');
    await page.locator('#password').fill('TestPass!2026');
    const tiles = ['/expense/filter/', '/users/birthday/today', '/leave/filter',
        '/class/attendance/', '/fees/fees-over-due/'];
    const dashboardResponses = Promise.all(tiles.map(path =>
        page.waitForResponse(response => new URL(response.url()).pathname.startsWith(path))));
    await page.locator('#login_btn').click();
    await expect(page).toHaveURL(/\/dashboard(?:\?.*)?$/);
    await expect(page.locator('body')).not.toContainText('Server Error');
    await expect.poll(() => page.evaluate(() => window.trans?.total)).toBe('Total');
    for (const response of await dashboardResponses) {
        expect(response.ok(), response.url()).toBe(true);
        expect(await response.finished()).toBeNull();
    }

    const confirmation = await page.goto('/password/confirm');
    expect(confirmation.ok()).toBe(true);
    await expect(page.getByRole('button', { name: 'Confirm Password' })).toBeVisible();
    const navigation = page.getByRole('button', { name: 'Toggle navigation' });
    if (await navigation.isVisible()) {
        await navigation.click();
        await expect(navigation).toHaveAttribute('aria-expanded', 'true');
    }
    await page.locator('#navbarDropdown').click();
    await expect(page.getByRole('link', { name: 'Logout' })).toBeVisible();
    expect(errors).toEqual([]);
});

test('ZQ-02-05/06 responsive sign-in supports keyboard controls and passes serious axe checks', async ({ page }) => {
    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    const toggle = page.getByRole('button', { name: 'Show password' });
    const password = page.locator('#password');
    await toggle.focus();
    await page.keyboard.press('Enter');
    await expect(password).toHaveAttribute('type', 'text');
    await expect(toggle).toHaveAttribute('aria-pressed', 'true');
    await page.keyboard.press('Space');
    await expect(password).toHaveAttribute('type', 'password');
    await expect(toggle).toHaveAttribute('aria-pressed', 'false');
    await expect(page.locator('#login_btn')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth))
        .toBeLessThanOrEqual(await page.evaluate(() => document.documentElement.clientWidth));

    const { violations } = await new AxeBuilder({ page })
        .include('#frmLogin')
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
        .analyze();
    expect(violations.filter(({ impact }) => ['critical', 'serious'].includes(impact))).toEqual([]);
});
