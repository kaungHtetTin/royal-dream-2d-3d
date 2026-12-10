const { test, expect } = require("@playwright/test");
const { fixtures } = require("./fixtures.cjs");

for (const type of [2, 3]) {
    test(`${type}D R immediately updates existing selections and resets on clear`, async ({ page }) => {
        const { errors } = await fixtures(page);
        await page.goto(`/app/#/buy?type=${type}&clock=${type === 3 ? 5 : 2}`);
        await expect(page.locator(".number-cell")).toHaveCount(type === 3 ? 1000 : 100);
        const seed = type === 3 ? "123" : "12";
        const related = type === 3 ? ["123", "132", "213", "231", "312", "321"] : ["12", "21"];
        const r = page.locator('[data-action="reverse"]');
        await page.locator(`[data-number="${seed}"]`).click();
        await r.click();
        await expect(r).toHaveAttribute("aria-pressed", "true");
        await expect(r).toHaveCSS("background-color", "rgb(243, 204, 98)");
        await expect(r).toHaveCSS("color", "rgb(16, 13, 5)");
        for (const number of related)
            await expect(page.locator(`[data-number="${number}"]`)).toHaveAttribute("aria-pressed", "true");
        // Turning R off follows the native grid traversal.
        await r.click();
        await expect(page.locator(".number-cell.selected")).toHaveCount(type === 3 ? 0 : 1);
        await expect(r).toHaveAttribute("aria-pressed", "false");
        await page.locator('[data-action="clear"]').click();
        // Partial groups must become selected together, never invert their members.
        await r.click();
        await page.locator(`[data-number="${seed}"]`).click();
        await expect(page.locator(".number-cell.selected")).toHaveCount(related.length);
        await page.locator(`[data-number="${seed}"]`).click();
        await expect(page.locator(".number-cell.selected")).toHaveCount(0);
        await page.locator(`[data-number="${type === 3 ? "007" : "07"}"]`).click();
        await expect(page.locator(".number-cell.selected")).toHaveCount(type === 3 ? 3 : 2);
        await page.locator('[data-action="clear"]').click();
        await expect(r).toHaveAttribute("aria-pressed", "false");
        await expect(page.locator(".number-cell.selected")).toHaveCount(0);
        // R must not select disabled numbers or duplicate identical digits.
        await page.locator(`[data-number="${type === 3 ? "909" : "11"}"]`).click();
        await r.click();
        await expect(page.locator(".number-cell.selected")).toHaveCount(type === 3 ? 2 : 1);
        await expect(page.locator(`[data-number="${type === 3 ? "099" : "99"}"]`)).toHaveAttribute("aria-pressed", "false");
        expect(errors).toEqual([]);
    });
}
