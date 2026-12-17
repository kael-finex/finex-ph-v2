import { expect, test } from '@playwright/test';

test('FINEX login shell renders without a server error', async ({ page }) => {
    const response = await page.goto('/login', { waitUntil: 'domcontentloaded' });

    expect(response?.status()).toBeLessThan(500);
    await expect(page).toHaveTitle(/FINEX\.PH/i);
    await expect(page.getByRole('heading', { name: /log in to your account/i })).toBeVisible();
});
