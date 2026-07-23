/**
 * Regenerate the screenshots used in the README.
 *
 *   php artisan migrate:fresh --seed     # demo data the shots depend on
 *   php artisan serve --port=8090
 *   node scripts/screenshots.mjs
 *
 * Drives the Chrome already installed on the machine through playwright-core,
 * so nothing extra is downloaded. Signs in with the seeded demo account whose
 * credentials the README publishes — these are fixture data in a local
 * instance, not secrets.
 *
 * Keeping this in the repository means the screenshots can be regenerated
 * after any interface change instead of quietly going stale, which is the
 * usual fate of images pasted into a README once and never revisited.
 */
import { chromium } from 'playwright-core';
import { mkdir } from 'node:fs/promises';

const BASE = process.env.SCREENSHOT_BASE_URL ?? 'http://localhost:8090';
const EMAIL = process.env.SCREENSHOT_EMAIL ?? 'admin@barmm.gov.ph';
const PASSWORD = process.env.SCREENSHOT_PASSWORD ?? 'password';
const OUT = 'docs/screenshots';

const CHROME =
    process.env.CHROME_PATH ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

/** Each shot: file name, path, and how long to let the page settle. */
const SHOTS = [
    ['dashboard', '/dashboard'],
    ['trial-balance', '/reports/trial-balance?fund_cluster_id=1&year=2026&month=7'],
    [
        'general-ledger',
        '/reports/general-ledger?account_id=4&fund_cluster_id=1&date_from=2026-06-01&date_to=2026-07-31',
    ],
    ['journals', '/reports/journals?journal_type=CRJ&fund_cluster_id=1&year=2026&month=7'],
    ['journal-entry-vouchers', '/gl/jevs'],
    ['disbursement-vouchers', '/disbursements/dvs'],
    ['official-receipts', '/collections/ors'],
    ['obligation-requests', '/disbursements/ors'],
];

const browser = await chromium.launch({ executablePath: CHROME });
const context = await browser.newContext({
    viewport: { width: 1440, height: 900 },
    deviceScaleFactor: 2, // retina, so the images stay sharp when scaled down
    colorScheme: 'dark',
});
const page = await context.newPage();

await mkdir(OUT, { recursive: true });

// Sign in once; the session carries across every shot.
await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
await page.fill('input[type="email"]', EMAIL);
await page.fill('input[type="password"]', PASSWORD);
await Promise.all([page.waitForURL('**/dashboard', { timeout: 15000 }), page.click('button[type="submit"]')]);

for (const [name, path] of SHOTS) {
    await page.goto(`${BASE}${path}`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(400); // let transitions finish
    await page.screenshot({ path: `${OUT}/${name}.png` });
    console.log(`  ${name}.png`);
}

await browser.close();
console.log(`\n${SHOTS.length} screenshots written to ${OUT}/`);
