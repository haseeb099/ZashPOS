/**
 * Barcode scans and product-grid clicks should increase quantity on an
 * identical product and unit instead of adding another line.
 */
export function shouldMergeCartLine(settingsMerge, mergeSameLine) {
    return settingsMerge === true || mergeSameLine === true;
}

export function findMergeableCartIndex(products, cartProduct, canMerge) {
    if (!Array.isArray(products) || !cartProduct) {
        return -1;
    }

    const allow = typeof canMerge === 'function' ? canMerge : () => true;

    return products.findIndex((product) => {
        return product
            && product.product_id === cartProduct.product_id
            && product.tax_group_id === cartProduct.tax_group_id
            && product.unit_id === cartProduct.unit_id
            && product.unit_quantity_id === cartProduct.unit_quantity_id
            && allow(product, cartProduct) !== false;
    });
}
