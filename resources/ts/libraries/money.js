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
