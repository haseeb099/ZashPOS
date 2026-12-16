import { expect } from "@playwright/test";
import { chooseFieldOption } from "./vue-field";

export default async function changeTaxSettings( page, index = 1 ) {
    /**
     * click on a link that text includes "Settings".
     */
    await page.locator( '#menu-settings > a' ).click();
    await page.locator( 'a[href*="/dashboard/settings/pos"]' ).click();
    await page.waitForURL(/\/dashboard\/settings\/pos/, { timeout: 15_000 });
    await expect(page).toHaveURL(/\/dashboard\/settings\/pos/);

    /**
     * Click on tab having text "VAT Settings"
     */
    await page.click('span:has-text("VAT Settings")');

    /**
     * We should see input with this attribute name="ns_pos_vat"
     */
    await chooseFieldOption( page, 'ns_pos_vat' );
    void index;

    /**
     * Click on the save button
     */
    await page.click('button:has-text("Save Settings"), ns-button:has-text("Save")');

    /**
     * We should see a message having "The form has been"
     */
    await page.waitForSelector('text=The form has been', { state: 'visible' });
}