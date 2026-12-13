import { expect, test, type Page } from '@playwright/test';
import { apiResult, apiSend, listProducts } from '../helpers/api';
import { authState } from '../helpers/auth';
import { baseURL } from '../load-env';

test.use({ storageState: authState('admin') });

async function enableRegisters(page: Page, enabled: 'yes' | 'no'): Promise<void> {
    const types = await apiSend(page, 'get', '/api/crud/ns.payments-types?per_page=20');
    const rows = (types.data as Array<{ id?: number; identifier?: string }> | undefined) ?? [];
    const cash = rows.find((row) => row.identifier === 'cash-payment') ?? rows[0];
    const registers: Record<string, string> = {
        ns_pos_registers_enabled: enabled,
        ns_pos_registers_default_change_payment_type: String(cash?.id ?? 1),
        ns_pos_disbursement: 'no',
    };

    await apiSend(page, 'post', '/api/settings/pos', {
        registers,
        features: {
            ns_pos_order_types: ['takeaway', 'delivery', 'dine-in'],
        },
    });
}

async function closeOwnRegister(page: Page): Promise<void> {
    const { status, body } = await apiResult(page, 'get', '/api/cash-registers/used');

    if (status !== 200) {
        return;
    }

    const data = body.data as { register?: { id?: number } } | undefined;
    const id = Number(data?.register?.id || 0);

    if (id > 0) {
        await apiSend(page, 'post', `/api/cash-registers/close/${id}`, { amount: 0 });
    }
}

async function createClosedRegister(page: Page, name: string): Promise<number> {
    const body = await apiSend(page, 'post', '/api/crud/ns.cash-registers', {
        name,
        general: {
            status: 'closed',
        },
    });
    const data = body.data as { entry?: { id?: number } } | undefined;

    return Number(data?.entry?.id);
}

async function openRegisterWithClicks(page: Page, name: string): Promise<void> {
    await expect(page.locator('#loader')).toHaveCount(0, { timeout: 20000 });
    const picker = page.locator('#ns-pos-cash-registers-popup');

    if (!await picker.isVisible().catch(() => false) && await page.locator('.is-popup').count() === 0) {
        await page.getByRole('button', { name: /Cash Register/ }).click();
    }

    await expect(picker).toBeVisible({ timeout: 30000 });
    const tile = picker.locator('.grid > div').filter({ hasText: name });
    await expect(tile).toBeVisible();
    await tile.click();

    const dialog = page.locator('.is-popup[focused="true"]');
    await expect(dialog.locator('#numpad')).toBeVisible();
    await dialog.locator('#numpad').getByText('5', { exact: true }).click();
    await dialog.locator('#numpad').getByText('Enter', { exact: true }).click();
    await page.locator('#confirm-popup').getByRole('button', { name: 'Yes' }).click();
    await expect(page.locator('.is-popup')).toHaveCount(0, { timeout: 20000 });
}

async function closeRegisterAndDismissSummary(page: Page): Promise<void> {
    await page.getByRole('button', { name: /Cash Register/ }).click();
    const options = page.locator('.is-popup[focused="true"]');
    await options.getByRole('heading', { name: 'Close', exact: true }).click();

    const closing = page.locator('.is-popup[focused="true"]');
    await closing.getByText('Enter', { exact: true }).click();
    await page.locator('#confirm-popup').getByRole('button', { name: 'Yes' }).click();

    const summary = page.locator('#alert-popup');
    await expect(summary).toBeVisible({ timeout: 20000 });
    await expect(summary).toContainText(/Register closed/i);
    await expect(page.locator('#ns-pos-cash-registers-popup')).toHaveCount(0);
    const report = summary.getByRole('link', { name: 'Open Z-Report' });
    await expect(report).toBeVisible();
    await report.click({ trial: true });
    await summary.getByRole('button', { name: 'Ok' }).click();
    await expect(page.locator('#ns-pos-cash-registers-popup')).toBeVisible({ timeout: 30000 });
}

async function sellWithRealClicks(page: Page, productName: string, barcode: string): Promise<void> {
    const barcodeBox = page.getByLabel('Barcode');
    await barcodeBox.click();
    await barcodeBox.fill(barcode);
    await barcodeBox.press('Enter');
    await expect(page.locator('#cart-products-table')).toContainText(productName);

    const grid = page.locator('#grid-items');
    const category = grid.locator('.cell-item').first();
    const categoryName = (await category.locator('h3').innerText()).trim();
    await category.click();
    await expect(page.locator('#grid-breadcrumb')).toContainText(categoryName);
    const productTile = grid.locator('.cell-item').first();
    await expect(productTile).toBeVisible();
    const addedName = (await productTile.locator('h3').innerText()).trim();
    await productTile.click();
    const units = page.locator('#ns-units-selector');

    if (await units.waitFor({ state: 'visible', timeout: 4000 }).then(() => true).catch(() => false)) {
        await units.locator('.ns-numpad-key').first().click();
    }

    await expect(page.locator('#cart-products-table')).toContainText(addedName);
    await page.locator('#pay-button').click();

    const orderType = page.getByText('Define The Order Type');

    if (await orderType.isVisible().catch(() => false)) {
        await page.getByText('Take Away', { exact: true }).click();
    }

    const payment = page.locator('#ns-payment-popup');
    await expect(payment).toBeVisible();
    await payment.locator('[data-cash-key="1"]').click();
    await payment.locator('[data-cash-key="full"]').click();
    await page.locator('#confirm-popup').getByRole('button', { name: 'Yes' }).click();
    await expect(payment).toBeHidden({ timeout: 30000 });
    await expect(page.locator('.is-popup')).toHaveCount(0);
}

test('cashier and admin use real clicks to open a register, scan, tap, and pay', async ({ browser, page }) => {
    test.setTimeout(240000);
    const adminName = process.env.E2E_ADMIN_USER || '';
    const stamp = Date.now().toString(36);
    const adminRegister = `Admin Till ${stamp}`;
    const cashierRegister = `Cashier Till ${stamp}`;
    let adminRegisterId = 0;
    let cashierRegisterId = 0;

    await enableRegisters(page, 'yes');
    adminRegisterId = await createClosedRegister(page, adminRegister);
    cashierRegisterId = await createClosedRegister(page, cashierRegister);
    expect(adminRegisterId).toBeGreaterThan(0);
    expect(cashierRegisterId).toBeGreaterThan(0);

    const products = await listProducts(page);
    const product = products[0];
    const detail = await apiSend(page, 'get', `/api/products/${product.id}`);
    const barcode = String((detail as { barcode?: string }).barcode || (detail.data as { barcode?: string } | undefined)?.barcode || '');
    expect(barcode.length).toBeGreaterThan(0);

    const cashier = await browser.newContext({ storageState: authState('cashier'), baseURL: baseURL() });
    const cashierPage = await cashier.newPage();

    try {
        await closeOwnRegister(page);
        await closeOwnRegister(cashierPage);

        await page.goto('/dashboard/pos');
        await openRegisterWithClicks(page, adminRegister);
        await sellWithRealClicks(page, product.name, barcode);
        await expect(page.locator('.is-popup')).toHaveCount(0);
        await expect(page.locator('#ns-pos-cash-registers-popup')).toHaveCount(0);

        await cashierPage.goto('/dashboard/pos');
        await expect(cashierPage.locator('#loader')).toHaveCount(0, { timeout: 20000 });
        const picker = cashierPage.locator('#ns-pos-cash-registers-popup');

        if (!await picker.isVisible().catch(() => false) && await cashierPage.locator('.is-popup').count() === 0) {
            await cashierPage.getByRole('button', { name: /Cash Register/ }).click();
        }

        await expect(picker).toBeVisible({ timeout: 30000 });
        const occupied = picker.locator('.grid > div').filter({ hasText: adminRegister });
        await expect(occupied).toContainText(adminName);
        await occupied.click();
        await expect(cashierPage.locator('#snack-wrapper')).toContainText(new RegExp(`${adminName} has it open`, 'i'));
        await expect(picker).toBeVisible();

        await openRegisterWithClicks(cashierPage, cashierRegister);
        await sellWithRealClicks(cashierPage, product.name, barcode);
        await expect(cashierPage.locator('.is-popup')).toHaveCount(0);
        await expect(cashierPage.locator('#ns-pos-cash-registers-popup')).toHaveCount(0);

        await closeRegisterAndDismissSummary(page);
    } finally {
        await closeOwnRegister(cashierPage).catch(() => undefined);
        await closeOwnRegister(page).catch(() => undefined);
        await cashier.close();
        await apiSend(page, 'delete', `/api/crud/ns.cash-registers/${adminRegisterId}`).catch(() => undefined);
        await apiSend(page, 'delete', `/api/crud/ns.cash-registers/${cashierRegisterId}`).catch(() => undefined);
        await enableRegisters(page, 'no').catch(() => undefined);
    }
});
