import { usePage } from '@inertiajs/react';
import { figure } from '@/lib/digits';
import type { SharedProps } from '@/types/page';

/*
| How many rows a tab lists, beside its name (round 3 #11, owner 2026-11-10: tabs with counts everywhere): Latin
| digits, the page's grouping, muted. Only on tabs that filter a list (plan pick K1). Nothing when the page has no
| count for it.
*/

export function TabCount({ count, test }: { count: number | undefined; test?: string }) {
    const { locale } = usePage<SharedProps>().props;

    return count === undefined ? null : (
        <span className="tabular-nums text-label-12 text-muted-foreground" data-test={test}>
            {figure(locale, count)}
        </span>
    );
}
