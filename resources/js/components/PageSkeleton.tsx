import { Skeleton } from '@/components/ui/skeleton';
import { type Shape, skeletonShape } from '@/lib/skeleton-shape';
import { useTranslator } from '@/lib/t';

/*
| The page coming, drawn in grey while it loads (owner, 2026-12-05, shop-design.md §19): the layouts put it in place of
| the content, inside the frame that stays. Its shape follows the address being opened, so the page "fills in"
| rather than jumping: the shop's home, a list of cards, a product, the cart, a panel list, a panel form, or a plain page.
*/

function Cards({ count }: { count: number }) {
    return (
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
            {Array.from({ length: count }, (_, index) => (
                <div key={index} className="grid gap-2 rounded-xl border border-border p-2">
                    <Skeleton className="aspect-square w-full rounded-lg" />
                    <Skeleton className="h-4 w-3/4" />
                    <Skeleton className="h-4 w-1/3" />
                    <Skeleton className="h-control w-full" />
                </div>
            ))}
        </div>
    );
}

function Lines({ count, className = '' }: { count: number; className?: string }) {
    return (
        <div className={`grid gap-2 ${className}`}>
            {Array.from({ length: count }, (_, index) => (
                <Skeleton key={index} className={`h-4 ${index === count - 1 ? 'w-2/3' : 'w-full'}`} />
            ))}
        </div>
    );
}

function Shaped({ shape }: { shape: Shape }) {
    switch (shape) {
        case 'home':
            return (
                <div className="grid gap-8">
                    <Skeleton className="aspect-[16/6] w-full rounded-xl" />
                    <Skeleton className="h-7 w-48" />
                    <Cards count={4} />
                </div>
            );
        case 'cards':
            return (
                <div className="grid gap-5">
                    <Skeleton className="h-4 w-40" />
                    <Skeleton className="h-8 w-64" />
                    <Cards count={8} />
                </div>
            );
        case 'product':
            return (
                <div className="grid gap-8 md:grid-cols-2">
                    <Skeleton className="aspect-square w-full rounded-xl" />
                    <div className="grid content-start gap-4">
                        <Skeleton className="h-4 w-24" />
                        <Skeleton className="h-8 w-3/4" />
                        <Skeleton className="h-24 w-full rounded-xl" />
                        <Skeleton className="h-control w-full" />
                        <Lines count={3} />
                    </div>
                </div>
            );
        case 'cart':
            return (
                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <div className="grid content-start gap-3">
                        <Skeleton className="h-8 w-32" />
                        {Array.from({ length: 3 }, (_, index) => (
                            <Skeleton key={index} className="h-28 w-full rounded-xl" />
                        ))}
                    </div>
                    <Skeleton className="h-64 w-full rounded-xl" />
                </div>
            );
        case 'list':
            return (
                <div className="grid gap-5">
                    <Skeleton className="h-7 w-56" />
                    <Skeleton className="h-control w-full max-w-xl" />
                    <div className="grid gap-2 rounded-xl border border-border p-card">
                        {Array.from({ length: 8 }, (_, index) => (
                            <Skeleton key={index} className="h-9 w-full" />
                        ))}
                    </div>
                </div>
            );
        case 'form':
            return (
                <div className="grid gap-5">
                    <Skeleton className="h-7 w-56" />
                    {Array.from({ length: 2 }, (_, index) => (
                        <div key={index} className="grid gap-4 rounded-xl border border-border p-card">
                            <Skeleton className="h-5 w-40" />
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Skeleton className="h-control w-full" />
                                <Skeleton className="h-control w-full" />
                            </div>
                        </div>
                    ))}
                </div>
            );
        default:
            return (
                <div className="grid max-w-3xl gap-5">
                    <Skeleton className="h-8 w-64" />
                    <Lines count={6} />
                </div>
            );
    }
}

/** The page being opened, in grey. `role="status"` says it is loading, once, to a screen reader. */
export function PageSkeleton({ path, className = '' }: { path: string; className?: string }) {
    const t = useTranslator();
    const shape = skeletonShape(path);

    return (
        <div role="status" aria-live="polite" className={className} data-test="page-skeleton" data-shape={shape}>
            <span className="sr-only">{t('ui.loading')}</span>
            <Shaped shape={shape} />
        </div>
    );
}
