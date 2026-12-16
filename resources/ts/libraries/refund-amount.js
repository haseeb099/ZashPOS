import { roundMoney } from './money.js';

/**
 * Same payout as OrdersService::allocateRefundPayout:
 * returned merchandise minus its share of discount and coupons,
 * plus exclusive tax and refunded shipping, capped at what was collected.
 * A refund that returns every remaining unit at the sold price pays the rest.
 */
export function refundPayout({
    subtotal,
    discount = 0,
    coupons = 0,
    taxType = 'inclusive',
    lines = [],
    shipping = 0,
    tendered = 0,
    orderTotal = 0,
    alreadyRefunded = 0,
    precision = 2,
    returnsEverything = false,
    shippingKept = 0,
}) {
    const lineGross = lines.reduce((sum, line) => {
        return sum + (Number(line.unit_price) || 0) * (Number(line.quantity) || 0);
    }, 0);
    const base = Number(subtotal) || 0;
    const share = base > 0 ? Math.min(1, lineGross / base) : 0;
    const allocatedDiscount = roundMoney((Number(discount) || 0) * share, precision);
    const allocatedCoupons = roundMoney((Number(coupons) || 0) * share, precision);
    let allocatedTax = 0;

    if (taxType === 'exclusive') {
        allocatedTax = lines.reduce((sum, line) => {
            const originalQuantity = Number(line.original_quantity || line.quantity) || 0;

            if (originalQuantity <= 0) {
                return sum;
            }

            return sum + (Number(line.tax_value) || 0) * ((Number(line.quantity) || 0) / originalQuantity);
        }, 0);
        allocatedTax = roundMoney(allocatedTax, precision);
    }

    let net = roundMoney(
        lineGross - allocatedDiscount - allocatedCoupons + allocatedTax + (Number(shipping) || 0),
        precision,
    );
    net = Math.max(0, net);

    const collected = Math.min(Number(tendered) || 0, Math.max(0, Number(orderTotal) || 0));
    const refundable = Math.max(0, roundMoney(collected - (Number(alreadyRefunded) || 0), precision));

    // The refund that returns everything left pays what is left, so the
    // refunds add up to the sold total instead of drifting by a cent.
    if (returnsEverything && (Number(tendered) || 0) >= (Number(orderTotal) || 0)) {
        net = Math.max(0, roundMoney(refundable - (Number(shippingKept) || 0), precision));
    }

    return Math.min(net, refundable);
}
