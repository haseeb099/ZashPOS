/**
 * Coupon schedule shared by the POS and the server.
 * Empty valid_until means no expiry. Empty hour fields mean no daily restriction.
 * Both hour fields set are a time-of-day window, including overnight windows.
 *
 * @param {{ valid_until?: string|null, valid_hours_start?: string|null, valid_hours_end?: string|null }} coupon
 * @param {Date} now
 * @returns {{ ok: boolean, reason?: string }}
 */
export function couponCanBeUsed(coupon, now = new Date()) {
    if (coupon?.valid_until) {
        const until = parseLocalDateTime(coupon.valid_until);

        if (until && now.getTime() > until.getTime()) {
            return { ok: false, reason: 'expired' };
        }
    }

    const start = minutesOfDay(coupon?.valid_hours_start);
    const end = minutesOfDay(coupon?.valid_hours_end);

    if (start === null || end === null) {
        return { ok: true };
    }

    const current = now.getHours() * 60 + now.getMinutes();
    const inside = end >= start
        ? current >= start && current <= end
        : current >= start || current <= end;

    return inside ? { ok: true } : { ok: false, reason: 'hours' };
}

function minutesOfDay(value) {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    const match = String(value).match(/(\d{1,2}):(\d{2})/);

    if (!match) {
        return null;
    }

    return Number(match[1]) * 60 + Number(match[2]);
}

function parseLocalDateTime(value) {
    const match = String(value).match(/(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?/);

    if (!match) {
        const parsed = new Date(value);

        return Number.isNaN(parsed.getTime()) ? null : parsed;
    }

    return new Date(
        Number(match[1]),
        Number(match[2]) - 1,
        Number(match[3]),
        Number(match[4]),
        Number(match[5]),
        Number(match[6] || 0),
    );
}
