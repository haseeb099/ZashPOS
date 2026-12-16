import { expect, type Page } from '@playwright/test';

/**
 * Read the visible selection for a native select or a Vue dropdown.
 */
export async function readFieldSelection( page: Page, fieldName: string ): Promise<string> {
    const native = page.locator( `select[name="${fieldName}"]` );

    if ( await native.count() ) {
        const value = await native.first().inputValue();
        const label = ( ( await native.first().locator( 'option:checked' ).textContent() ) || '' ).trim();

        return `${value} ${label}`.trim();
    }

    const field = page.locator( `[name="${fieldName}"]` ).first();
    await expect( field ).toBeVisible( { timeout: 10_000 } );

    return ( await field.innerText() ).trim();
}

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
