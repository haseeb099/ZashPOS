/**
 * Half-up money rounding at the currency precision.
 * Matches CurrencyService::rounded() for the values the POS and the server share.
 */
export function roundMoney(value, precision = 2) {
    const amount = Number(value);
    const places = Number.isFinite(Number(precision)) ? Number(precision) : 2;

    if (!Number.isFinite(amount)) {
        return 0;
    }

    const factor = 10 ** places;
    const sign = amount < 0 ? -1 : 1;

    return sign * Math.round((Math.abs(amount) + Number.EPSILON) * factor) / factor;
}

/**
 * Product VAT applies unless the POS is explicitly disabled, flat, or variable.
 * An unset mode uses the product tax group, same as the server.
 */
export function productTaxesApply(posVat) {
    return !['disabled', 'flat_vat', 'variable_vat'].includes(posVat);
}

/**
 * Tax group for a cart line, whether it was added from the grid
 * (group lives on the catalog product) or a barcode
 * (group must be copied onto the line; $original() may be a thinner object).
 */
export function resolveProductTaxGroup(product) {
    const original = typeof product?.$original === 'function' ? (product.$original() || {}) : {};
    const candidates = [
        product?.tax_group,
        original?.tax_group,
        original?.product?.tax_group,
    ];

    return candidates.find((group) => Array.isArray(group?.taxes) && group.taxes.length > 0) || null;
}

export function resolveProductTaxType(product, fallbackTaxType = null) {
    const original = typeof product?.$original === 'function' ? (product.$original() || {}) : {};
    const taxType = product?.tax_type || original?.tax_type || original?.product?.tax_type || fallbackTaxType;

    return taxType === 'inclusive' || taxType === 'exclusive' ? taxType : null;
}

/**
 * Exclusive or inclusive tax for a line that was just added, before any order reload.
 */
export function resolveLineTax(product, { fallbackTaxType = null, precision = 2 } = {}) {
    const group = resolveProductTaxGroup(product);
    const rate = (group?.taxes || []).reduce((sum, tax) => sum + (Number(tax.rate) || 0), 0);
    const taxType = resolveProductTaxType(product, fallbackTaxType);
    const quantity = Number(product?.quantity) || 0;
    const unitPrice = Number(product?.unit_price) || 0;

    if (rate > 0) {
        return lineTax({ unitPrice, quantity, rate, taxType, precision });
    }

    const quantities = typeof product?.$quantities === 'function' ? (product.$quantities() || {}) : {};
    const perUnit = Number(quantities.sale_price_tax || quantities.wholesale_price_tax || 0);

    if (perUnit > 0 && taxType) {
        return roundMoney(perUnit * quantity, precision);
    }

    return 0;
}

/**
 * Line tax from the unit price and the summed tax-group rate.
 * Exclusive tax is (rounded gross − rounded net) × quantity.
 */
export function lineTax({ unitPrice, quantity, rate, taxType, precision = 2 }) {
    const unit = roundMoney(unitPrice, precision);
    const qty = Number(quantity) || 0;
    const taxRate = Number(rate) || 0;

    if (qty === 0 || taxRate === 0 || taxType === 'disabled' || taxType === '' || taxType == null) {
        return 0;
    }

    if (taxType === 'exclusive') {
        const gross = roundMoney((unit * (100 + taxRate)) / 100, precision);

        return roundMoney((gross - unit) * qty, precision);
    }

    if (taxType === 'inclusive') {
        const net = roundMoney((unit * 100) / (100 + taxRate), precision);

        return roundMoney((unit - net) * qty, precision);
    }

    return 0;
}

/**
 * Cart total: discount and coupons come off the net subtotal.
 * Exclusive tax is added after that, and is not itself discounted.
 */
export function cartTotals({
    subtotal,
    discountType = 'none',
    discountRate = 0,
    discountFlat = 0,
    couponValue = 0,
    tax = 0,
    shipping = 0,
    taxType = 'inclusive',
    precision = 2,
}) {
    const discount = discountType === 'percentage'
        ? roundMoney((Number(subtotal) * Number(discountRate)) / 100, precision)
        : roundMoney(discountFlat, precision);
    const coupons = roundMoney(couponValue, precision);
    const exclusiveTax = taxType === 'exclusive' ? roundMoney(tax, precision) : 0;
    const total = Math.max(0, roundMoney(
        Number(subtotal) + Number(shipping || 0) + exclusiveTax - discount - coupons,
        precision,
    ));

    return { discount, coupons, tax: exclusiveTax, total };
}
