import { useState } from 'react';
import { Button } from '@/components/ui/button';

/*
| A partner's map (changes-2026-12.md §2.3, owner Q10 (a)): Google's Maps Embed API in a frame - **nothing from Google
| loads until Show Map is pressed**, as the videos' tiles (VideoTile): before, a plain box with the button and a line
| saying so. With no key on the server (`map` null) the box is an "Open in Google Maps" link instead, in a new tab.
|
| The frame carries its own referrer policy, as the videos' player does: the site's `same-origin` would send Google no
| referrer, and a key restricted to the site's addresses then refuses to draw the map.
*/

type Words = { show: string; note: string; open: string; title: string };

export function MapBox({ map, link, words }: { map: string | null; link: string | null; words: Words }) {
    const [shown, setShown] = useState(false);

    if (map === null) {
        return link === null ? null : (
            <a href={link} target="_blank" rel="noopener noreferrer" className="inline-flex w-fit items-center gap-1 text-label-14 text-primary underline-offset-4 hover:underline" data-test="map-link">
                {words.open}
            </a>
        );
    }

    return shown ? (
        <span className="relative block aspect-[4/3] w-full overflow-hidden rounded-lg bg-gray-100" data-test="map-frame">
            <iframe src={map} title={words.title} referrerPolicy="strict-origin-when-cross-origin" loading="lazy" allowFullScreen className="absolute inset-0 size-full border-0" data-test="map-iframe" />
        </span>
    ) : (
        <span className="grid aspect-[4/3] w-full place-content-center justify-items-center gap-3 rounded-lg bg-gray-100 p-4 text-center" data-test="map-box">
            <Button type="button" variant="outline" onClick={() => setShown(true)} data-test="show-map">
                {words.show}
            </Button>
            <span className="max-w-64 text-copy-13 text-muted-foreground">{words.note}</span>
            {link === null ? null : (
                <a href={link} target="_blank" rel="noopener noreferrer" className="text-label-13 text-primary underline-offset-4 hover:underline" data-test="map-link">
                    {words.open}
                </a>
            )}
        </span>
    );
}
