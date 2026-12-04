import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/**
 * The address of another page being opened, while it loads; null otherwise (owner, 2026-12-05, shop-design.md §19).
 * The layouts draw a skeleton of that page in place of the content until it arrives, and the top progress line is off.
 *
 * Only a page change counts: a GET to another path, not prefetched, not a partial reload. A form sent, a filter or a
 * Show More stays on the page with its own spinner. Read after mounting, so the server's HTML and the first render agree.
 */
export function usePageVisit(): string | null {
    const [opening, setOpening] = useState<string | null>(null);

    useEffect(() => {
        const offStart = router.on('start', (event) => {
            const visit = event.detail.visit;

            if (
                visit.method === 'get' &&
                !visit.prefetch &&
                visit.only.length === 0 &&
                visit.except.length === 0 &&
                visit.url.pathname !== window.location.pathname
            ) {
                setOpening(visit.url.pathname);
            }
        });
        const offFinish = router.on('finish', () => setOpening(null));

        return () => {
            offStart();
            offFinish();
        };
    }, []);

    return opening;
}
