import { Link } from '@inertiajs/react';
import { Note } from '@/components/Note';
import { Button } from '@/components/ui/button';
import { useTranslator } from '@/lib/t';

/*
| The note a page of the other delivery mode shows (changes-2026-12.md §3.2 #3): "This store delivers by …" and a button to
| the page of the mode it uses. Its own small module: the Carriers page loads it too, within its budget.
*/

export const D = 'shipping::admin_dealerships';

export const LIST = '/admin/shipping/dealerships';

export const CARRIERS = '/admin/shipping/carriers';

export type Mode = 'CARRIERS' | 'DEALERSHIPS';

/** "This store delivers by …" and the button to the page of the mode it uses (§3.2 #3). */
export function OtherModeNote({ mode, storeCode }: { mode: Mode; storeCode: string }) {
    const t = useTranslator();
    const href = `${mode === 'CARRIERS' ? CARRIERS : LIST}?store=${encodeURIComponent(storeCode)}`;

    return (
        <Note
            variant="warning"
            data-test="other-mode"
            action={
                <Button asChild variant="outline" size="sm">
                    <Link href={href} data-test="go-other-mode">
                        {t(mode === 'CARRIERS' ? `${D}.other_mode.go_carriers` : `${D}.other_mode.go_dealerships`)}
                    </Link>
                </Button>
            }
        >
            {t(mode === 'CARRIERS' ? `${D}.other_mode.by_carriers` : `${D}.other_mode.by_dealerships`)}
        </Note>
    );
}

