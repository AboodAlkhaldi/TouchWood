import { router } from '@inertiajs/react';
import { useState } from 'react';
import { ActionButton } from '@/components/ActionButton';
import { PanelDialog } from '@/components/PanelDialog';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Field, FieldDescription, FieldLabel } from '@/components/ui/field';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Switch } from '@/components/ui/switch';
import { useTranslator } from '@/lib/t';
import { D, LIST, type Mode } from './note';

/*
| What the Dealerships screens share (changes-2026-12.md §3.2, §3.6): the words' group, the addresses, a dealership's name
| in the page's language, and the store's delivery card - the mode and "Dealership orders: staff contact only", changed by
| a Super Admin only. The note a page of the other mode shows is note.tsx's, which the Carriers page loads too.
*/

export { D, LIST, type Mode };

/** The dealership's name in the page's language; its Arabic one stands in for a missing English one (Content's rule). */
export function nameIn(locale: string, names: { nameAr: string; nameEn: string }): string {
    return locale === 'ar' ? names.nameAr : names.nameEn || names.nameAr;
}

/**
 * The store's delivery (§3.2 #1, §3.6): Carriers or Dealerships, asked before it changes, and the staff-contact switch, saved
 * when it flips. Read-only for anyone but a Super Admin.
 */
export function ModeCard({ mode, staffContactOnly, mayChange, storeCode }: { mode: Mode; staffContactOnly: boolean; mayChange: boolean; storeCode: string }) {
    const t = useTranslator();
    const [asking, setAsking] = useState<Mode | null>(null);
    const [busy, setBusy] = useState(false);
    const post = (path: string, data: Record<string, string | boolean>, done?: () => void) =>
        router.post(`${LIST}/${path}`, { store: storeCode, ...data }, { preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false), onSuccess: done });

    return (
        <Card data-test="delivery-mode">
            <CardHeader>
                <CardTitle className="text-heading-16 text-foreground">{t(`${D}.mode.title`)}</CardTitle>
                {mayChange ? null : <CardDescription className="text-copy-13 text-muted-foreground">{t(`${D}.mode.only_super_admin`)}</CardDescription>}
            </CardHeader>
            <CardContent className="grid gap-5">
                {mayChange ? (
                    <RadioGroup value={mode} onValueChange={(next) => (next === mode ? undefined : setAsking(next as Mode))} aria-label={t(`${D}.mode.label`)} className="grid gap-3">
                        {(['CARRIERS', 'DEALERSHIPS'] as const).map((each) => (
                            <Field key={each} orientation="horizontal" className="items-start">
                                <RadioGroupItem value={each} id={`mode-${each}`} disabled={busy} data-test={`mode-${each}`} />
                                <div className="grid gap-1">
                                    <FieldLabel htmlFor={`mode-${each}`} className="font-medium">
                                        {t(`${D}.mode.${each}`)}
                                    </FieldLabel>
                                    <FieldDescription>{t(`${D}.mode.${each}_help`)}</FieldDescription>
                                </div>
                            </Field>
                        ))}
                    </RadioGroup>
                ) : (
                    <div className="grid gap-1">
                        <p className="text-label-14 text-foreground" data-test="mode-text">
                            {t(`${D}.mode.${mode}`)}
                        </p>
                        <p className="text-copy-13 text-muted-foreground">{t(`${D}.mode.${mode}_help`)}</p>
                    </div>
                )}

                <Field orientation="horizontal" className="items-start">
                    {mayChange ? (
                        <Switch id="staff-contact-only" checked={staffContactOnly} disabled={busy} onCheckedChange={(on) => post('staff-contact', { on })} data-test="staff-contact-only" />
                    ) : null}
                    <div className="grid gap-1">
                        <FieldLabel htmlFor={mayChange ? 'staff-contact-only' : undefined} className="font-medium">
                            {t(`${D}.mode.staff_only`)}
                            {mayChange ? null : <span data-test="staff-contact-text">{`: ${t(staffContactOnly ? `${D}.mode.on` : `${D}.mode.off`)}`}</span>}
                        </FieldLabel>
                        <FieldDescription>{t(`${D}.mode.staff_only_help`)}</FieldDescription>
                    </div>
                </Field>
            </CardContent>

            <PanelDialog
                open={asking !== null}
                onOpenChange={(open) => (open ? undefined : setAsking(null))}
                title={t(`${D}.mode.confirm_title`, { mode: asking === null ? '' : t(`${D}.mode.${asking}`) })}
                description={asking === null ? '' : t(`${D}.mode.confirm_${asking}`)}
                busy={busy}
                confirm={
                    <ActionButton loading={busy} onClick={() => post('mode', { mode: asking ?? mode }, () => setAsking(null))} data-test="confirm-mode">
                        {t(`${D}.mode.confirm`)}
                    </ActionButton>
                }
            >
                {null}
            </PanelDialog>
        </Card>
    );
}
