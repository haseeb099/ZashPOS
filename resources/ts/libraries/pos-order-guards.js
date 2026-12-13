export const UNPAID_ORDERS_KITCHEN_MESSAGE = 'Enable Allow Unpaid Orders in Settings > Orders to send to kitchen.';

export function hasSelectedCustomer(customer) {
    const id = Number(customer?.id);

    return Number.isInteger(id) && id > 0;
}

export function defaultCustomerId(value) {
    const id = Number(value);

    if (!Number.isInteger(id) || id <= 0) {
        return null;
    }

    return id;
}

export function allowsUnpaidOrders(value) {
    return value !== 'no' && value !== false && value !== 0 && value !== '0';
}
