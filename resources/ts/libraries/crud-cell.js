/**
 * CRUD cells may be a plain value or a link object `{ type, label, href }`.
 * Some lists also receive that object already JSON-encoded as text.
 */
export function crudCellLink( value ) {
    let cell = value;

    if ( typeof cell === 'string' ) {
        const trimmed = cell.trim();

        if ( trimmed.startsWith( '{' ) ) {
            try {
                cell = JSON.parse( trimmed );
            } catch ( error ) {
                return null;
            }
        }
    }

    if ( cell && typeof cell === 'object' && cell.type === 'link' && cell.label != null ) {
        return {
            label: String( cell.label ),
            href: cell.href ? String( cell.href ) : '',
            target: cell.target ? String( cell.target ) : '_self',
        };
    }

    return null;
}

export function crudBlankDateCell( identifier, value ) {
    if ( identifier !== 'valid_hours_start' && identifier !== 'valid_hours_end' ) {
        return false;
    }

    return value == null || String( value ).trim() === '';
}

export function crudCellText( value ) {
    const link = crudCellLink( value );

    if ( link ) {
        return link.label;
    }

    if ( value == null ) {
        return '';
    }

    if ( typeof value === 'object' ) {
        if ( value.label != null ) {
            return String( value.label );
        }

        return '';
    }

    return String( value );
}
