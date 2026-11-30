const { test, expect } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

// Render the shared admin shell with isolated SQLite fixtures, never production data.
test.beforeAll(() => {
    execFileSync('php', ['artisan', 'test', '--filter=AdminVoucherFiltersTest::test_defaults_show_all_history_with_consistent_totals'], { stdio: 'pipe' });
});

test.beforeEach(async ({ page, baseURL }) => {
    const html = fs.readFileSync(path.resolve('storage/app/previews/admin-voucher-filters.html'), 'utf8')
        .replaceAll('http://localhost', baseURL);
    await page.route('**/admin/vouchers/2d**', route => route.fulfill({ contentType: 'text/html', body: html }));
    await page.route('**/api/admin-notify*', route => route.fulfill({ json: { transaction_req: 0, withdraw_req: 0 } }));
});

for (const width of [360, 390, 768, 1024, 1199]) {
    test(`navigation opens and closes at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 844 });
        await page.goto('/admin/vouchers/2d');
        const sidebar = page.locator('#accordionSidebar');
        const open = page.getByRole('button', { name: 'Open navigation', exact: true });
        await expect(sidebar).toBeHidden();
        await expect(open).toBeVisible();
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
        expect((await page.locator('.admin-topbar').boundingBox()).x).toBe(0);

        await open.click();
        await expect(sidebar).toBeVisible();
        await expect(page.getByRole('dialog', { name: 'Admin sidebar' })).toBeVisible();
        await expect(sidebar.getByRole('button', { name: 'Close navigation', exact: true })).toBeFocused();
        await expect(sidebar.getByRole('link', { name: /Dashboard/ })).toBeVisible();
        await expect(sidebar.getByRole('link', { name: 'MM 2D Vouchers', exact: true })).toBeVisible();
        await expect.poll(async () => (await sidebar.boundingBox()).x).toBe(0);
        await page.screenshot({ path: `storage/app/previews/admin-navigation-${width}-open.png` });
        await page.keyboard.press('Escape');
        await expect(sidebar).toBeHidden();
        await expect(open).toBeFocused();

        await open.click();
        await page.locator('[data-admin-sidebar-close]').click();
        await expect(sidebar).toBeHidden();
        await open.click();
        await page.locator('[data-admin-sidebar-backdrop]').click({ position: { x: width - 10, y: 100 } });
        await expect(sidebar).toBeHidden();
        await expect(page.locator('body')).not.toHaveClass(/admin-navigation-locked/);
    });
}

test('drawer traps focus and resets correctly across desktop resize', async ({ page }) => {
    await page.setViewportSize({ width: 1024, height: 800 });
    await page.goto('/admin/vouchers/2d');
    await page.getByRole('button', { name: 'Open navigation', exact: true }).click();
    await page.keyboard.press('Shift+Tab');
    await expect(page.locator('#accordionSidebar').getByRole('link', { name: /Logout/ })).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(page.locator('[data-admin-sidebar-close]')).toBeFocused();
    await page.setViewportSize({ width: 1200, height: 800 });
    await expect(page.locator('#accordionSidebar')).toBeVisible();
    await expect(page.locator('[data-admin-sidebar-toggle]')).toBeHidden();
    await expect(page.locator('body')).not.toHaveClass(/admin-navigation-locked/);
    await expect(page.locator('#content-wrapper')).not.toHaveAttribute('inert');
    await page.setViewportSize({ width: 768, height: 800 });
    await expect(page.locator('#accordionSidebar')).toBeHidden();
    await page.getByRole('button', { name: 'Open navigation', exact: true }).click();
    await expect(page.locator('#accordionSidebar')).toBeVisible();
});

test('desktop keeps full navigation visible', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/admin/vouchers/2d');
    await expect(page.locator('#accordionSidebar')).toBeVisible();
    await expect(page.locator('[data-admin-sidebar-toggle]')).toBeHidden();
    await expect(page.getByRole('link', { name: /Dashboard/ })).toBeVisible();
    expect((await page.locator('.admin-topbar').boundingBox()).x).toBe(214);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
});
