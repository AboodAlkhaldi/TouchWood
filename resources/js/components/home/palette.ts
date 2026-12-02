/*
| The admin home's chart colours (dashboard.md §4): our tokens - brand navy, copper, then the information blue and
| the greys - read from the CSS variables, so light, dark and a campaign theme repaint them. Apart from the charts
| themselves, so the page's legends name the same colours before the charts' own code arrives.
*/

/** The parts' colours, in order: the largest part first takes the brand. */
export const PALETTE = ['var(--primary)', 'var(--copper-700)', 'var(--blue-700)', 'var(--muted-foreground)', 'var(--sand-ink)', 'var(--gray-alpha-500)'];

/** The n-th part's colour, round again past the last. */
export function colour(index: number): string {
    return PALETTE[index % PALETTE.length] ?? 'var(--primary)';
}
