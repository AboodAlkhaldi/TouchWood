import { lazy, Suspense, useEffect, useRef, useState, type ReactNode } from 'react';
import { cn } from 'cn';
import { ShopPhoto, type PhotoSizes } from '@/components/shop/ShopPhoto';
import { VideoTile, type ShopVideo } from '@/components/shop/VideoTile';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTranslator } from '@/lib/t';

/*
| The gallery of a project's page and a partner's (content.md §1.13, flags-2026-11.md S4.3-S4.4; changes-2026-12.md §2.3):
| the first photo large and two beside it, a phone's strip, every photo opening in the shop's photo viewer and every video
| playing there. Moved out of the project's page as it was, for the partner's page to draw the same.
*/

// The viewer is fetched when a first photo is opened, not with the page (the script budget, frontend.md §5).
const PhotoViewer = lazy(() => import('@/components/shop/PhotoViewer').then((module) => ({ default: module.PhotoViewer })));

/**
 * The gallery (S4.3): from a tablet up the first photo or video large, two thirds wide, and the next two stacked beside
 * it, the third carrying how many more there are; on a phone one large and a strip to swipe. The videos come after the
 * photos (S4.4), each a tile with YouTube's thumbnail, a play mark and its title. Every photo opens in the viewer at its
 * own place, and every video plays there.
 */
export function Gallery({ photos, videos, label, viewerTitle }: { photos: PhotoSizes[]; videos: ShopVideo[]; label: string; viewerTitle: string }) {
    const t = useTranslator();
    const [open, setOpen] = useState<{ index: number; play: boolean } | null>(null);
    // The tile that opened the viewer: focus goes back to it on close (the viewer unmounts, so Radix cannot).
    const opener = useRef<HTMLElement | null>(null);
    const total = photos.length + videos.length;
    const show = (index: number, tile: HTMLElement) => {
        opener.current = tile;
        setOpen({ index, play: index >= photos.length });
    };

    useEffect(() => {
        if (open === null && opener.current !== null) {
            const tile = opener.current;
            opener.current = null;
            tile.focus();
        }
    }, [open]);

    if (total === 0) {
        return null;
    }

    const more = total - 3;
    // A tile of the gallery: a photo's button, or a video's tile, which opens the viewer playing it.
    const tile = (index: number, size: 'detail' | 'card' | 'thumb', className: string, test?: string, extra?: ReactNode) => {
        const video = videos[index - photos.length];

        return video ? (
            <VideoTile video={video} label={t('content::shop.project.video_play')} onPress={(pressed) => show(index, pressed)} small={size === 'thumb'} className={className} test={test}>
                {extra}
            </VideoTile>
        ) : (
            <Button type="button" variant="ghost" size="xs" aria-label={t('content::shop.project.photo_open', { number: index + 1, total })} onClick={(event) => show(index, event.currentTarget)} className={cn('h-auto rounded-none px-0 hover:bg-transparent [&_img]:transition-opacity hover:[&_img]:opacity-85', className)} data-test={test}>
                <ShopPhoto photo={photos[index] ?? null} size={size} alt="" eager={index === 0} className="absolute inset-0 size-full" />
                {extra}
            </Button>
        );
    };

    return (
        <section aria-label={label} data-test="project-photos">
            <div className={total === 1 ? 'grid grid-cols-1 gap-3' : 'grid grid-cols-1 gap-3 sm:grid-cols-3'}>
                {tile(0, 'detail', total === 1 ? 'relative block aspect-[3/2] w-full overflow-hidden rounded-lg sm:aspect-[2/1]' : 'relative block aspect-[3/2] w-full overflow-hidden rounded-lg sm:col-span-2', 'gallery-main')}
                {total > 1 ? (
                    <ul className={total === 2 ? 'grid grid-rows-1 gap-3 max-sm:hidden' : 'grid grid-rows-2 gap-3 max-sm:hidden'} data-test="gallery-stack">
                        {[1, 2].filter((index) => index < total).map((index) => (
                            <li key={index} className="relative min-h-0">
                                {tile(
                                    index,
                                    'card',
                                    'absolute inset-0 block overflow-hidden rounded-lg',
                                    'gallery-tile',
                                    index === 2 && more > 0 ? (
                                        <Badge className="tabular-nums absolute end-2 bottom-2 bg-black/60 text-white" data-test="gallery-more">
                                            {`+${more}`}
                                        </Badge>
                                    ) : null,
                                )}
                            </li>
                        ))}
                    </ul>
                ) : null}
                {/* A phone's strip: a plain row that scrolls sideways, as the product page's (S4.4 left room for videos this way). */}
                {total > 1 ? (
                    <ul className="flex gap-2 overflow-x-auto pb-3 sm:hidden" data-test="gallery-strip">
                        {Array.from({ length: total - 1 }, (_, at) => (
                            <li key={at} className="w-28 shrink-0">
                                {tile(at + 1, 'thumb', 'relative block aspect-[3/2] w-full overflow-hidden rounded-md', videos[at + 1 - photos.length] ? 'strip-video' : undefined)}
                            </li>
                        ))}
                    </ul>
                ) : null}
            </div>
            {open === null ? null : (
                <Suspense fallback={null}>
                    <PhotoViewer items={[...photos.map((photo) => ({ photo })), ...videos.map((video) => ({ video }))]} index={open.index} play={open.play} onIndex={(index) => setOpen(index === null ? null : { index, play: false })} title={viewerTitle} />
                </Suspense>
            )}
        </section>
    );
}
