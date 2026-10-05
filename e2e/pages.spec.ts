import { expect, test, type Page } from '@playwright/test';
import { execSync } from 'child_process';

/**
 * The forms work in a real browser: add a workflow channel, refuse a
 * retired connector URL, add a rule with a filter and quiet hours, turn it
 * off, and open the log. Nothing is sent to Microsoft (no event fires; test
 * messages are not clicked).
 */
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

test('add a channel and a rule from the pages', async ({ page }) => {
    await signIn(page);

    await page.goto('/p/teams', { waitUntil: 'networkidle' });
    await expect(page.getByText('Send webhook alerts to a channel')).toBeVisible();

    await page.getByRole('button', { name: 'Add channel' }).click();
    await page.locator('#teams-channel-name').fill('Receiving > Dock');
    await page.locator('#teams-channel-url').fill('https://default7c1e2d3f4a5b.6c.environment.api.powerplatform.com/powerautomate/automations/direct/workflows/9e8d7c6b5a4f3e2d1c0b9a8f7e6d5c4b/triggers/manual/paths/invoke?api-version=1&sv=1.0&sig=receivingSignatureNeverShownR3c5');
    await page.getByRole('button', { name: 'Save' }).click();
    await expect(page.getByRole('cell', { name: /Receiving > Dock/ })).toBeVisible();
    await expect(page.locator('body')).not.toContainText('receivingSignatureNeverShown');

    // A retired Office 365 connector URL is refused with its own message.
    await page.getByRole('button', { name: 'Add channel' }).click();
    await page.locator('#teams-channel-name').fill('Old connector');
    await page.locator('#teams-channel-url').fill('https://acme.webhook.office.com/webhookb2/abc@def/IncomingWebhook/123/456');
    await page.getByRole('button', { name: 'Save' }).click();
    await expect(page.getByText('Office 365 connector webhooks are retired')).toBeVisible();
    await page.keyboard.press('Escape');

    await page.goto('/p/teams/rules', { waitUntil: 'networkidle' });
    await page.getByRole('button', { name: 'Add rule' }).click();
    await page.locator('#teams-rule-name').fill('Receiving alerts');
    await page.locator('#teams-rule-channel').selectOption({ label: 'Receiving > Dock' });
    await page.getByLabel('Purchase order received').check();
    await page.getByLabel('Stock adjusted').check();
    await page.locator('#teams-rule-qty').fill('25');
    await page.locator('#teams-rule-quiet-from').fill('21:00');
    await page.locator('#teams-rule-quiet-to').fill('06:30');
    await page.locator('#teams-rule-digest').selectOption('hourly');
    await page.getByRole('button', { name: 'Save' }).click();

    const row = page.getByRole('row', { name: /Receiving alerts/ });
    await expect(row).toContainText('Minimum quantity 25');
    await expect(row).toContainText('Hourly digest, quiet 21:00 to 06:30');

    await row.getByRole('button', { name: 'Turn off' }).click();
    await expect(page.getByRole('row', { name: /Receiving alerts/ })).toContainText('Off');

    await page.goto('/p/teams/log', { waitUntil: 'networkidle' });
    await page.getByRole('button', { name: /^Failed/ }).click();
    await expect(page.getByText('Out of stock: Lock washer M6')).toBeVisible();
    await expect(page.getByText('Low stock: Hex bolt M8')).toHaveCount(0);
});
