/**
 * POS mutates one order object and emits it again. Vue skips the update when
 * a subscriber assigns that same object, so the payment popup keeps the
 * opening render: Payment List stays 0 and Update never appears, while the
 * cash keypad (which re-renders for its own screen value) shows the new Paid
 * amount. Hand subscribers a new order and a new payments array.
 *
 * @param {object | null | undefined} order
 * @returns {object | null | undefined}
 */
export function publishOrder(order) {
    if (!order || typeof order !== 'object') {
        return order;
    }

    return {
        ...order,
        payments: Array.isArray(order.payments) ? order.payments.slice() : [],
    };
}
