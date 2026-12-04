import { IconChevronDown } from '@tabler/icons-react';
import { ContentLink } from '@/components/content/ContentLink';
import { LanguageSwitch } from '@/components/shop/LanguageSwitch';
import { ThemeToggle } from '@/components/Preferences';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';

/*
| The shop footer's parts that only work in the browser (shop-design.md §16 point 6), loaded once the page is there, as
| the newsletter box is: they cost no shop page its JavaScript budget. The footer's links themselves are drawn by the
| server in the layout (from 640 px, and for search engines); a phone's folds repeat them under their titles.
*/

export type FooterColumn = { title: string; links: { link: string; text: string }[] };

/** On a phone each column folds under its title, so the links are never a heap. */
export default function FooterFolds({ columns, store, locale, fallbackTitle }: { columns: FooterColumn[]; store: string; locale: string; fallbackTitle: string }) {
    return (
        <div className="grid border-t border-border sm:hidden" data-test="footer-folds">
            {columns.map((column, index) => (
                <Collapsible key={index} className="border-b border-border">
                    <CollapsibleTrigger className="group flex min-h-12 w-full items-center justify-between text-label-14 font-semibold text-foreground hover:text-primary" data-test="footer-fold">
                        {column.title || fallbackTitle}
                        <IconChevronDown aria-hidden="true" className="size-4 transition-transform group-data-[state=open]:rotate-180" />
                    </CollapsibleTrigger>
                    <CollapsibleContent>
                        <nav aria-label={column.title || fallbackTitle} className="pb-3">
                            <ul className="grid">
                                {column.links.map((item) => (
                                    <li key={item.link + item.text}>
                                        <ContentLink link={item.link} store={store} locale={locale} className="flex min-h-10 items-center text-copy-14 text-muted-foreground hover:text-foreground hover:underline underline-offset-4">
                                            {item.text}
                                        </ContentLink>
                                    </li>
                                ))}
                            </ul>
                        </nav>
                    </CollapsibleContent>
                </Collapsible>
            ))}
        </div>
    );
}

/** The theme switch and the language, for everybody, signed in or not (the account menu and the drawer keep theirs). */
export function FooterPreferences({ shop, locale, url, alternate }: { shop: Parameters<typeof LanguageSwitch>[0]['shop']; locale: string; url: string; alternate: string | null }) {
    return (
        <div className="flex flex-wrap items-center gap-3" data-test="footer-preferences">
            <ThemeToggle to="/preferences" size="small" />
            <LanguageSwitch shop={shop} locale={locale} url={url} alternate={alternate} test="footer-language" />
        </div>
    );
}
