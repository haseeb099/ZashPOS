import { expect, type Page } from '@playwright/test';

/**
 * Settings and product forms use Vue dropdowns (ns-select / ns-search-select)
 * instead of native select elements.
 */
export async function chooseFieldOption( page: Page, fieldName: string, optionText?: string ): Promise<void> {
    const native = page.locator( `select[name="${fieldName}"]` );

    if ( await native.count() ) {
        if ( optionText ) {
            await native.first().selectOption( { label: optionText } );
        } else {
            await native.first().selectOption( { index: 1 } );
        }

        return;
    }

    const field = page.locator( `[name="${fieldName}"]` ).first();
    await expect( field ).toBeVisible();
    await field.click();

    const options = page.locator( '.ns-select-results li' );
    await expect( options.first() ).toBeVisible();

    if ( optionText ) {
        await options.filter( { hasText: optionText } ).first().click();
    } else {
        const count = await options.count();
        await options.nth( count > 1 ? 1 : 0 ).click();
    }
}
