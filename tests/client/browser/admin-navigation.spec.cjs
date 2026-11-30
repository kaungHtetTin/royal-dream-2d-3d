const { test, expect } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

// Render the shared admin shell with isolated SQLite fixtures, never production data.
test.beforeAll(() => {
    execFileSync('php', ['artisan', 'test', '--filter=AdminVoucherFiltersTest::(test_defaults_show_all_history_with_consistent_totals|test_admin_top_up_layout_preview)'], { stdio: 'pipe' });
});

test.beforeEach(async ({ page, baseURL }) => {
    const html = fs.readFileSync(path.resolve('storage/app/previews/admin-voucher-filters.html'), 'utf8')
        .replaceAll('http://localhost', baseURL);
    await page.route('**/admin/vouchers/2d**', route => route.fulfill({ contentType: 'text/html', body: html }));
    await page.route('**/api/admin-notify*', route => route.fulfill({ json: { transaction_req: 0, withdraw_req: 0 } }));
});

for (const width of [360, 390, 576, 768, 820, 991]) {
    test(`navigation opens and closes at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 844 });
        await page.goto('/admin/vouchers/2d');
        const sidebar = page.locator('#accordionSidebar');
        const toggle = page.locator('[data-admin-sidebar-toggle]');
        const open = page.getByRole('button', { name: 'Open navigation', exact: true });
        await expect(sidebar).toBeHidden();
        await expect(open).toBeVisible();
        await expect(toggle).toHaveCount(1);
        await expect(page.locator('[data-admin-sidebar-close]')).toHaveCount(0);
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
        expect((await page.locator('.admin-topbar').boundingBox()).x).toBe(0);

        await open.click();
        await expect(sidebar).toBeVisible();
        await expect(page.getByRole('dialog', { name: 'Admin sidebar' })).toBeVisible();
        await expect(sidebar.getByRole('button', { name: 'Close navigation', exact: true })).toBeFocused();
        await expect(toggle).toHaveCount(1);
        await expect(toggle.locator('i')).toHaveClass(/fa-times/);
        await expect(sidebar.getByRole('link', { name: /Dashboard/ })).toBeVisible();
        await expect(sidebar.getByRole('link', { name: 'MM 2D Vouchers', exact: true })).toBeVisible();
        await expect.poll(async () => (await sidebar.boundingBox()).x).toBe(0);
        await page.screenshot({ path: `storage/app/previews/admin-navigation-${width}-open.png` });
        await page.keyboard.press('Escape');
        await expect(sidebar).toBeHidden();
        await expect(open).toBeFocused();

        // Repeated clicks must operate the SAME button, including after animations.
        for (let cycle = 0; cycle < 3; cycle++) {
            await toggle.click();
            await expect(sidebar).toBeVisible();
            await toggle.click();
            await expect(sidebar).toBeHidden();
            await expect(toggle).toHaveCount(1);
            await expect(toggle.locator('i')).toHaveClass(/fa-bars/);
            await expect(page.locator('.admin-topbar [data-admin-sidebar-toggle]')).toBeVisible();
        }
        await open.click();
        await page.locator('[data-admin-sidebar-backdrop]').click({ position: { x: width - 10, y: 100 } });
        await expect(sidebar).toBeHidden();
        await expect(page.locator('body')).not.toHaveClass(/admin-navigation-locked/);
    });
}

test('drawer traps focus and resets correctly across desktop resize', async ({ page }) => {
    await page.setViewportSize({ width: 991, height: 800 });
    await page.goto('/admin/vouchers/2d');
    await page.getByRole('button', { name: 'Open navigation', exact: true }).click();
    await page.keyboard.press('Shift+Tab');
    await expect(page.locator('#accordionSidebar').getByRole('link', { name: /Logout/ })).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(page.locator('[data-admin-sidebar-toggle]')).toBeFocused();
    await page.setViewportSize({ width: 992, height: 800 });
    await expect(page.locator('#accordionSidebar')).toBeVisible();
    await expect(page.locator('[data-admin-sidebar-toggle]')).toBeHidden();
    await expect(page.locator('body')).not.toHaveClass(/admin-navigation-locked/);
    await expect(page.locator('#content-wrapper')).not.toHaveAttribute('inert');
    await page.setViewportSize({ width: 768, height: 800 });
    await expect(page.locator('#accordionSidebar')).toBeHidden();
    await page.getByRole('button', { name: 'Open navigation', exact: true }).click();
    await expect(page.locator('#accordionSidebar')).toBeVisible();
});

test('drawer submenu buttons and navigation links work on a short touch screen', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ baseURL, viewport: { width: 820, height: 500 }, hasTouch: true });
    const page = await context.newPage();
    const html = fs.readFileSync(path.resolve('storage/app/previews/admin-voucher-filters.html'), 'utf8')
        .replaceAll('http://localhost', baseURL);
    await page.route('**/admin/vouchers/2d**', route => route.fulfill({ contentType: 'text/html', body: html }));
    await page.goto('/admin/vouchers/2d');
    const toggle = page.locator('[data-admin-sidebar-toggle]');
    await toggle.tap();
    const reports = page.locator('#accordionSidebar .nav-toggle[aria-controls="report-nav"]');
    await reports.tap();
    await expect(reports).toHaveAttribute('aria-expanded', 'true');
    await expect(page.locator('#report-nav a').first()).toBeVisible();
    await reports.tap();
    await expect(page.locator('#report-nav')).toBeHidden();
    // A same-page navigation must close the drawer and leave content usable.
    await Promise.all([
        page.waitForNavigation(),
        page.locator('#voucher-nav').getByRole('link', { name: 'MM 2D Vouchers', exact: true }).tap(),
    ]);
    await expect(page.locator('#accordionSidebar')).toBeHidden();
    await expect(toggle).toBeVisible();
    await expect(page.getByLabel('Customer / voucher')).toBeEditable();
    await toggle.tap();
    await toggle.tap();
    await expect(page.locator('#accordionSidebar')).toBeHidden();
    await context.close();
});

for (const width of [992, 1024, 1152, 1199, 1280, 1366, 1440, 1920]) {
    test(`laptop and desktop keep full navigation visible at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/admin/vouchers/2d');
        await expect(page.locator('#accordionSidebar')).toBeVisible();
        await expect(page.locator('[data-admin-sidebar-toggle]')).toBeHidden();
        await expect(page.getByRole('link', { name: /Dashboard/ })).toBeVisible();
        expect((await page.locator('.admin-topbar').boundingBox()).x).toBe(214);
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    });
}

test('Top Up keeps its sidebar at laptop display scaling matching the screenshot', async ({ browser, baseURL }) => {
    // A 1920px screen at about 167% scaling provides a 1152 CSS-pixel viewport.
    const context = await browser.newContext({ baseURL, viewport: { width: 1152, height: 540 }, deviceScaleFactor: 5 / 3 });
    const page = await context.newPage();
    const html = fs.readFileSync(path.resolve('storage/app/previews/admin-top-up.html'), 'utf8')
        .replaceAll('http://localhost', baseURL);
    await page.route('**/admin/transactions', route => route.fulfill({ contentType: 'text/html', body: html }));
    await page.goto('/admin/transactions');
    await page.locator('.app-root').evaluate(root => root.dataset.theme = 'light');
    await expect(page.getByRole('heading', { name: 'Top Up', exact: true })).toBeVisible();
    await expect(page.locator('#accordionSidebar')).toBeVisible();
    await expect(page.locator('#accordionSidebar')).not.toHaveAttribute('inert');
    await expect(page.locator('[data-admin-sidebar-toggle]')).toBeHidden();
    await expect(page.locator('#accordionSidebar').getByRole('link', { name: /Top Up/ })).toBeVisible();
    expect((await page.locator('.admin-topbar').boundingBox()).x).toBe(214);
    expect((await page.locator('.admin-content').boundingBox()).x).toBe(214);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    await page.screenshot({ path: 'storage/app/previews/admin-top-up-laptop-scaled.png' });
    await context.close();
});
