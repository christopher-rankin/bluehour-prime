import { spawn } from 'node:child_process';
import { mkdir } from 'node:fs/promises';
import path from 'node:path';
import process from 'node:process';
import { setTimeout as delay } from 'node:timers/promises';
import { chromium } from '@playwright/test';

const host = process.env.PLAYWRIGHT_HOST || '127.0.0.1';
const port = process.env.PLAYWRIGHT_PORT || '8000';
const baseURL = process.env.PLAYWRIGHT_BASE_URL || `http://${host}:${port}`;
const targetPath = process.argv[2] || '/';
const outputArg = process.argv[3] || 'playwright-artifacts/latest.png';
const outputPath = path.resolve(process.cwd(), outputArg);

async function serverIsReachable(url) {
    try {
        const response = await fetch(url, { redirect: 'manual' });
        return response.ok || response.status >= 300;
    } catch (_error) {
        return false;
    }
}

async function waitForServer(url) {
    for (let attempt = 0; attempt < 60; attempt += 1) {
        if (await serverIsReachable(url)) {
            return;
        }

        await delay(1000);
    }

    throw new Error(`Timed out waiting for ${url}`);
}

async function main() {
    let serverProcess = null;
    const baseUrlAvailable = await serverIsReachable(baseURL);

    if (!baseUrlAvailable) {
        serverProcess = spawn(
            'php',
            ['artisan', 'serve', `--host=${host}`, `--port=${port}`],
            {
                cwd: process.cwd(),
                stdio: 'ignore',
            }
        );

        await waitForServer(baseURL);
    }

    const browser = await chromium.launch();

    try {
        const page = await browser.newPage({
            viewport: {
                width: 1440,
                height: 1400,
            },
        });
        const targetUrl = new URL(targetPath, `${baseURL}/`).toString();

        await mkdir(path.dirname(outputPath), { recursive: true });
        await page.goto(targetUrl, { waitUntil: 'networkidle' });
        await page.screenshot({ path: outputPath, fullPage: true });

        process.stdout.write(`${outputPath}\n`);
    } finally {
        await browser.close();

        if (serverProcess) {
            serverProcess.kill('SIGTERM');
        }
    }
}

main().catch((error) => {
    process.stderr.write(`${error instanceof Error ? error.message : String(error)}\n`);
    process.exitCode = 1;
});
