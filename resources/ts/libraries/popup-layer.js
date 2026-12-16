/**
 * Only the newest popup receives clicks. An older full-screen overlay,
 * including the register picker, must not sit above the dialog it opens
 * or stay clickable after it closes.
 */
export function popupLayerStyle(popup, index, popups) {
    const list = Array.isArray(popups) ? popups : [];
    const safeIndex = Number(index) || 0;
    const topIndex = Math.max(0, list.length - 1);

    return {
        zIndex: 80 + safeIndex,
        pointerEvents: list.length > 0 && safeIndex === topIndex ? 'auto' : 'none',
    };
}
