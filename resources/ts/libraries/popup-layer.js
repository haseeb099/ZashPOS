/**
 * The cash-register picker must stay above any later dialog.
 * A dialog opened on first login (password change, guide) used to cover
 * the register tiles and swallow clicks without a visible target.
 */
export function popupLayerStyle(popup, index, popups) {
    const list = Array.isArray(popups) ? popups : [];
    const priority = Number(popup?.config?.interactivePriority || 0);
    const safeIndex = Number(index) || 0;
    let highest = 0;

    list.forEach((item) => {
        highest = Math.max(highest, Number(item?.config?.interactivePriority || 0));
    });

    let topIndex = list.length - 1;

    list.forEach((item, itemIndex) => {
        if (Number(item?.config?.interactivePriority || 0) === highest) {
            topIndex = itemIndex;
        }
    });

    return {
        zIndex: 80 + safeIndex + (priority * 100),
        pointerEvents: safeIndex === topIndex ? 'auto' : 'none',
    };
}
