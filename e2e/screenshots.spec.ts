import { expect, test, type Page } from '@playwright/test';
import { execSync } from 'child_process';
import { fileURLToPath } from 'url';
import path from 'path';

/**
 * README screenshots. Only runs with SCREENSHOTS=1 (see playwright.config.ts).
 * The pages are also checked for the masked secrets: no workflow signature
 * may appear in the HTML.
 */
test.skip(!process.env.SCREENSHOTS, 'set SCREENSHOTS=1 to refresh the README screenshots');

const out = path.join(path.dirname(fileURLToPath(import.meta.url)), '..', 'docs', 'screenshots');

test.beforeAll(() => {
    execSync('php plugins/teams/e2e/seed.php', { cwd: process.cwd(), encoding: 'utf8' });
});

async function signIn(page: Page) {
    await page.goto('/login', { waitUntil: 'networkidle' });
    await page.locator('#email').fill('e2e-test@inventoros.test');
    await page.locator('#password').fill('E2ETestPassword123!');
    await page.keyboard.press('Enter');
    await page.waitForURL('**/dashboard');
}

const shot = (page: Page, name: string) => page.screenshot({ path: path.join(out, `${name}.png`), fullPage: true });

test('teams pages', async ({ page }) => {
    await signIn(page);

    await page.goto('/p/teams', { waitUntil: 'networkidle' });
    await expect(page.getByText('Warehouse Ops > Alerts')).toBeVisible();
    const html = await page.content();
    expect(html).not.toContain('demoSignatureOps');
    expect(html).not.toContain('demoSignatureApprovals');
    expect(html).not.toContain('5f0c9a1b2d3e4f5a6b7c8d9e0f1a2b3c');
    await shot(page, 'channels');

    await page.getByRole('button', { name: 'Add channel' }).click();
    await expect(page.getByLabel('Workflow webhook URL')).toBeVisible();
    await page.getByLabel('Name').first().fill('Receiving > Dock');
    await page.waitForTimeout(300);
    await page.screenshot({ path: path.join(out, 'add-channel.png') });
    await page.keyboard.press('Escape');

    await page.goto('/p/teams/rules', { waitUntil: 'networkidle' });
    await expect(page.getByText('Stock alerts, Toronto')).toBeVisible();
    await shot(page, 'rules');

    await page.getByRole('row', { name: /Large adjustments/ }).getByRole('button', { name: 'Edit' }).click();
    await expect(page.getByLabel('Minimum quantity')).toBeVisible();
    await page.waitForTimeout(300);
    await page.screenshot({ path: path.join(out, 'edit-rule.png'), fullPage: false });
    await page.keyboard.press('Escape');

    await page.goto('/p/teams/log', { waitUntil: 'networkidle' });
    await expect(page.getByText('Out of stock: Lock washer M6')).toBeVisible();
    await shot(page, 'delivery-log');
});
