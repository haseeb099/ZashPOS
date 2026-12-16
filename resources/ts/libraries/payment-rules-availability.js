/**
 * The payment popup shows "Payment rules unavailable" only when a customer is
 * still on the order and their group rules cannot be read.
 * A cart reset after a successful full payment has no customer; that must not
 * replace Submit with the warning (tendered 0 >= total 0).
 *
 * @param {object | null | undefined} order
 * @param {boolean} hasValidRules
 * @returns {boolean}
 */
export function shouldShowPaymentRulesUnavailable( order, hasValidRules ) {
    if ( ! order || ! order.customer ) {
        return false;
    }

    const tendered = Number( order.tendered ) || 0;
    const total = Number( order.total ) || 0;

    return tendered >= total && ! hasValidRules;
}
