import { expect, test } from '@playwright/test';

test('guest home renders', async ({ page }) => {
    await page.goto('/');

    await expect(page.getByRole('link', { name: 'Sign in to your account' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Register for an account' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Sign in to Bluehour Atlas' })).toBeVisible();
});
