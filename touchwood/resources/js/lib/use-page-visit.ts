import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { PageSkeleton } from '@/components/PageSkeleton';

type Skeleton = typeof PageSkeleton;

/** The skeleton, once its file has arrived: kept for every page after, so it draws the moment a click starts. */
let loaded: Skeleton | null = null;

/**
 * The address of another page being opened, while it loads, and the skeleton to draw for it (owner, 2026-12-05,
 * shop-design.md §19). The layouts draw it in place of the content until the page arrives; the top line is off.
 *
 * Only a page change counts: a GET to another path, not prefetched, not a partial reload. A form sent, a filter or a
 * Show More stays on the page with its own spinner. Read after mounting, so the server's HTML and the first render agree.
 *
 * The skeleton is its own small file, kept out of every page's budget (frontend.md §5): fetched once the page is shown,
 * so it is there before the first click. Until it is, the page simply stays while the next one loads.
 */
export function usePageVisit(): { opening: string | null; Skeleton: Skeleton | null } {
    const [opening, setOpening] = useState<string | null>(null);
    const [Skeleton, setSkeleton] = useState<Skeleton | null>(() => loaded);

    useEffect(() => {
        if (loaded === null) {
            void import('@/components/PageSkeleton').then((module) => {
                loaded = module.PageSkeleton;
                setSkeleton(() => loaded);
            });
        }

        const offStart = router.on('start', (event) => {
            const visit = event.detail.visit;

            if (
                visit.method === 'get' &&
                !visit.prefetch &&
                visit.only.length === 0 &&
                visit.except.length === 0 &&
                visit.url.pathname !== window.location.pathname
            ) {
                // The page keeps its height while the skeleton stands in, so the window does not scroll up to fit a
                // shorter page and overwrite the place Back returns to (LoadMoreBackTest).
                document.documentElement.style.minHeight = `${document.documentElement.scrollHeight}px`;
                setOpening(visit.url.pathname);
            }
        });
        const offFinish = router.on('finish', () => {
            document.documentElement.style.minHeight = '';
            setOpening(null);
        });

        return () => {
            offStart();
            offFinish();
        };
    }, []);

    return { opening, Skeleton };
}
