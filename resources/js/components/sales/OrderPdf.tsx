import { IconDownload } from '@tabler/icons-react';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useTranslator } from '@/lib/t';
import { W } from './admin';

/*
| "Download PDF" on an order (changes-2026-12.md §6): the language is picked at download, whatever the
| panel's - a plain link to the server, which makes the PDF on each press (never an Inertia visit).
*/

const LANGUAGES = [
    { code: 'ar', label: 'العربية' },
    { code: 'en', label: 'English' },
] as const;

/** The two language links, for any dropdown menu's content. */
export function OrderPdfItems({ orderId }: { orderId: string }) {
    return (
        <>
            {LANGUAGES.map((language) => (
                <DropdownMenuItem key={language.code} asChild>
                    <a href={`/admin/orders/${orderId}/pdf?lang=${language.code}`} lang={language.code} download data-test={`pdf-${language.code}`}>
                        {language.label}
                    </a>
                </DropdownMenuItem>
            ))}
        </>
    );
}

/** One button opening the two-language menu. */
export function OrderPdfButton({ orderId }: { orderId: string }) {
    const t = useTranslator();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button type="button" variant="outline" data-test="pdf">
                    <IconDownload aria-hidden="true" />
                    {t(`${W}.action.pdf`)}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <OrderPdfItems orderId={orderId} />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
