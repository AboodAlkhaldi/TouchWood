import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { SharedProps } from '@/types/page';

/** The shop's language button: the other language's name, its own address (the header, and the footer since shop-design.md §16). */
export function LanguageSwitch({
    shop,
    locale,
    url,
    alternate,
    test = 'language',
}: {
    shop: NonNullable<SharedProps['shop']>;
    locale: string;
    url: string;
    alternate: string | null;
    /** The buttons' test name: the footer's copy has its own, so the header's stays the one a test finds. */
    test?: string;
}) {
    return (
        <span className="flex items-center gap-1">
            {shop.languages
                .filter((language) => language !== locale)
                .map((language) => (
                    // The owner's #3 (2026-10-02): one button showing the other language's name; beside the country
                    // picker since flags-2026-11.md S1.2 (F2), a ghost button its height.
                    <Button key={language} variant="ghost" size="sm" asChild className="text-label-14">
                        <Link
                            data-test={`${test}-${language}`}
                            // The language is the second segment: /sa/ar/account becomes /sa/en/account.
                            href={alternate ?? url.replace(`/${shop.code}/${locale}`, `/${shop.code}/${language}`)}
                            // Written in the language being offered, never translated: somebody who
                            // cannot read the current one must still recognise it.
                            lang={language}
                        >
                            {language === 'ar' ? 'العربية' : 'English'}
                        </Link>
                    </Button>
                ))}
        </span>
    );
}
