/*
| Which skeleton a page being opened gets, from its address (owner, 2026-12-05, shop-design.md §19): PageSkeleton draws it.
*/

export type Shape = 'home' | 'cards' | 'product' | 'cart' | 'list' | 'form' | 'page';

/** The shape for an address: `/sa/ar/...` in the shop, `/admin/...` in the panel. */
export function skeletonShape(path: string): Shape {
    const parts = path.split('/').filter((part) => part !== '');

    if (parts[0] === 'admin') {
        const rest = parts.slice(1);
        const last = rest[rest.length - 1] ?? '';

        if (rest.length === 0) {
            return 'list';
        }

        // A new or edited record, or one record by its id (a ULID or a number): a form or a record's page.
        if (last === 'new' || rest.includes('edit') || /^[0-9a-z]{26}$/.test(last) || /^\d+$/.test(last)) {
            return 'form';
        }

        return 'list';
    }

    // The shop: the store's code and the language come first.
    const rest = parts.slice(2);
    const first = rest[0] ?? '';

    if (rest.length === 0) {
        return 'home';
    }

    if (first === 'products') {
        return 'product';
    }

    if (first === 'cart' || first === 'checkout') {
        return 'cart';
    }

    if (['categories', 'brands', 'search', 'offers', 'campaigns'].includes(first) || (first === 'account' && rest[1] === 'wishlist')) {
        return 'cards';
    }

    return 'page';
}
