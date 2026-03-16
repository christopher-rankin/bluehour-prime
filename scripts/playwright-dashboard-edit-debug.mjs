import { chromium } from '@playwright/test';
import path from 'node:path';
import process from 'node:process';

const baseURL = process.env.PLAYWRIGHT_BASE_URL || 'http://127.0.0.1:8000';
const email = process.env.PLAYWRIGHT_EMAIL || 'playwright-debug@bluehour.local';
const password = process.env.PLAYWRIGHT_PASSWORD || 'playwright-pass-123';
const outputPath = path.resolve(
    process.cwd(),
    process.argv[2] || 'playwright-artifacts/dashboard-edit-debug.png'
);

const browser = await chromium.launch();

try {
    const page = await browser.newPage({
        viewport: { width: 1600, height: 1200 },
    });

    await page.goto(`${baseURL}/login`, { waitUntil: 'networkidle' });
    await page.getByLabel('Email').fill(email);
    await page.getByLabel('Password').fill(password);
    await page.getByRole('button', { name: 'Sign In' }).click();
    await page.waitForURL(/\/$/, { waitUntil: 'networkidle' });
    await page.getByRole('button', { name: 'Edit Layout' }).click();
    await page.waitForTimeout(800);

    const overlayInfo = await page.evaluate(() => {
        const overlay = document.querySelector('[data-dashboard-grid-overlay]');
        const grid = document.querySelector('#dashboard-grid');
        const shell = document.querySelector('.dashboard-shell');

        if (!(overlay instanceof HTMLElement) || !(grid instanceof HTMLElement) || !(shell instanceof HTMLElement)) {
            return null;
        }

        const overlayStyle = window.getComputedStyle(overlay);
        const gridStyle = window.getComputedStyle(grid);
        const overlayRect = overlay.getBoundingClientRect();
        const gridRect = grid.getBoundingClientRect();

        return {
            shellClasses: shell.className,
            overlayOpacity: overlayStyle.opacity,
            overlayDisplay: overlayStyle.display,
            overlayVisibility: overlayStyle.visibility,
            overlayBackgroundImage: overlayStyle.backgroundImage,
            overlayBackgroundSize: overlayStyle.backgroundSize,
            overlayWidth: overlayRect.width,
            overlayHeight: overlayRect.height,
            gridWidth: gridRect.width,
            gridHeight: gridRect.height,
            gridBackground: gridStyle.backgroundImage,
            gridMinHeight: gridStyle.minHeight,
        };
    });

    await page.screenshot({ path: outputPath, fullPage: true });

    process.stdout.write(`${JSON.stringify({ outputPath, overlayInfo }, null, 2)}\n`);
} finally {
    await browser.close();
}
