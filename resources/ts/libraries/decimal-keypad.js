/**
 * @typedef {{ identifier?: string | number, value?: string | number }} DecimalKey
 * @typedef {{ value: string, allSelected: boolean, submit: boolean }} DecimalKeypadState
 */

/**
 * Decimal entry: typing 5 yields 5, typing 5 then . then 5 yields 5.5.
 * The previous cents keypad treated 5 as 0.05 and 100 as 1.00.
 *
 * @param {string} current
 * @param {DecimalKey} key
 * @param {boolean} allSelected
 * @returns {DecimalKeypadState}
 */
export function applyDecimalKey(current, key, allSelected) {
    let value = current === undefined || current === null || current === '' ? '0' : String(current);

    if (key.identifier === 'next') {
        return {
            value,
            allSelected: false,
            submit: true,
        };
    }

    if (key.identifier === 'backspace') {
        if (allSelected) {
            return { value: '0', allSelected: false, submit: false };
        }

        const next = value.slice(0, -1);

        return {
            value: next === '' || next === '-' || next === '.' ? '0' : next,
            allSelected: false,
            submit: false,
        };
    }

    if (key.identifier === 'dot' || key.value === '.') {
        if (allSelected || value === '0') {
            return { value: '0.', allSelected: false, submit: false };
        }

        if (! value.includes('.')) {
            return { value: `${value}.`, allSelected: false, submit: false };
        }

        return { value, allSelected: false, submit: false };
    }

    const digit = String(key.value ?? '');

    if (! /^\d$/.test(digit)) {
        return { value, allSelected, submit: false };
    }

    if (allSelected || value === '0') {
        return { value: digit, allSelected: false, submit: false };
    }

    return { value: `${value}${digit}`, allSelected: false, submit: false };
}

/**
 * @param {string} value
 */
export function decimalKeypadNumber(value) {
    if (value === undefined || value === null || value === '' || value === '.' || value === '0.') {
        return 0;
    }

    const parsed = Number.parseFloat(value);

    return Number.isFinite(parsed) ? parsed : 0;
}
