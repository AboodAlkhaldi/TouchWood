import { usePage } from '@inertiajs/react';
import { IconLanguage } from '@tabler/icons-react';
import { choosePreference } from '@/components/Preferences';
import { Button } from '@/components/ui/button';
import type { SharedProps } from '@/types/page';

/** The panel's language in one press. Written in the language offered, never translated: someone who cannot read the current one must still find it. */
export function LanguageButton() {
    const { locale } = usePage<SharedProps>().props;
    const other = locale === 'ar' ? 'en' : 'ar';
    const offered = other === 'ar' ? 'العربية' : 'English';

    return (
        <Button variant="ghost" size="sm" className="min-w-0" lang={other} data-test="language" onClick={() => choosePreference('locale', other, '/admin/preferences')}>
            <IconLanguage aria-hidden="true" data-icon="inline-start" />
            <span className="max-md:hidden">{offered}</span>
        </Button>
    );
}
