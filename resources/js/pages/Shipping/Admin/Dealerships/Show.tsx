import { type KeyboardEvent, lazy, Suspense, useState } from 'react';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { AdminLayout } from '@/layouts/AdminLayout';
import { ActionButton } from '@/components/ActionButton';
import { TextareaField, TextField } from '@/components/Fields';
import { FormError } from '@/components/FormError';
import { Note } from '@/components/Note';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Field, FieldDescription, FieldError, FieldLabel, FieldLegend, FieldSet } from '@/components/ui/field';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Switch } from '@/components/ui/switch';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useTranslator } from '@/lib/t';
import { useChecks } from '@/lib/use-checks';
import type { DealershipPage } from '@/types/generated/Modules/Shipping/Presentation/Http/Resource';
import type { SharedProps } from '@/types/page';
import { PlaceChips } from '../Carriers/prices';
import type { AreaGroup } from './AreasDialog';
import { MoneyBlock } from './money';
import { D, LIST, nameIn } from './parts';

// The areas' dialog - its fee box and the place picker - loads when it is first opened (frontend.md §5, the page budget).
const AreasDialog = lazy(() => import('./AreasDialog').then((module) => ({ default: module.AreasDialog })));

/*
| A dealership's Orders tab (changes-2026-12.md §2.5, §3.3; P8, P9): beside its Page tab (Content's, its own address and
| Save), its order side - order emails (1 to 3), their language, on or off, internal notes, and the areas it serves grouped
| by delivery fee, an area with none "agreed with the dealership". Saved whole with its own Save, sending the version the
| page read. Read-only for whoever may only view.
*/

type Form = {
    emails: [string, string, string];
    email_locale: string;
    active: boolean;
    notes: string;
    groups: AreaGroup[];
};

let made = 0;

/** A group's own key on the page, for the dialog to find it again. */
function nextKey(): string {
    made += 1;

    return `group-${made}`;
}

/** A typed fee in the smallest unit, or null when empty or not a number: what makes two groups one. */
function minorOf(text: string, decimals: number): number | null {
    const value = Number(text.trim());

    return text.trim() === '' || !Number.isFinite(value) ? null : Math.round(value * 10 ** decimals);
}

export default function Show(page: DealershipPage) {
    const t = useTranslator();
    const { locale } = usePage<SharedProps>().props;
    const name = nameIn(locale, page);
    const other = locale === 'ar' ? page.nameEn : page.nameAr;
    const form = useForm<Form>({
        emails: [page.emails[0] ?? '', page.emails[1] ?? '', page.emails[2] ?? ''],
        email_locale: page.emailLocale,
        active: page.active,
        notes: page.notes,
        groups: page.groups.map((group) => ({ key: nextKey(), fee: group.fee === null ? '' : (group.fee.minor / 10 ** page.decimals).toFixed(page.decimals), places: group.places })),
    });
    const [editing, setEditing] = useState<AreaGroup | 'new' | null>(null);
    const errors = form.errors as Record<string, string | undefined>;
    const filled = form.data.emails.filter((email) => email.trim() !== '');
    const checks = useChecks([
        ...form.data.emails.map((email, at) => ({ id: `email_${at}`, label: t(`${D}.form.email`, { number: at + 1 }), value: email, rules: { email: true, required: at === 0 && filled.length === 0 } })),
        { id: 'notes', label: t(`${D}.form.notes`), value: form.data.notes, rules: { length: { max: 1000 } } },
    ]);

    /** The dialog's fee and places into the groups: out of every other group, merged into one with the same fee. */
    function place(fee: string, places: AreaGroup['places']) {
        const ids = new Set(places.map((each) => each.id));
        const editingKey = editing !== null && editing !== 'new' ? editing.key : null;
        let groups = form.data.groups.filter((group) => group.key !== editingKey).map((group) => ({ ...group, places: group.places.filter((each) => !ids.has(each.id)) }));
        const same = groups.find((group) => (group.fee.trim() === '' ? fee === '' : minorOf(group.fee, page.decimals) === minorOf(fee, page.decimals) && fee !== ''));

        if (same !== undefined) {
            groups = groups.map((group) => (group.key === same.key ? { ...group, places: [...group.places, ...places] } : group));
        } else {
            groups = [...groups, { key: editingKey ?? nextKey(), fee, places }];
        }

        form.setData('groups', groups.filter((group) => group.places.length > 0));
        setEditing(null);
    }

    function submit() {
        form.transform((data) => ({
            store: page.storeCode,
            version: page.version,
            emails: data.emails,
            email_locale: data.email_locale,
            active: data.active,
            notes: data.notes,
            groups: data.groups.map((group) => ({ fee: group.fee, places: group.places.map((each) => each.id) })),
        }));
        form.post(`${LIST}/${page.id}`, { preserveScroll: true, preserveState: true, onSuccess: () => form.setDefaults() });
    }

    const tabs = (
        <Tabs value="orders" activationMode="manual" className="min-w-0">
            <TabsList className="max-w-full min-w-0 overflow-x-auto" aria-label={t(`${D}.tabs_label`)}>
                <TabsTrigger value="page" asChild className="flex-none px-3">
                    <Link
                        href={page.pageHref}
                        data-test="tab-page"
                        onKeyDown={(event: KeyboardEvent<HTMLAnchorElement>) => {
                            if (event.key === ' ') {
                                event.preventDefault();
                                router.visit(page.pageHref);
                            }
                        }}
                    >
                        {t(`${D}.tabs.page`)}
                    </Link>
                </TabsTrigger>
                <TabsTrigger value="orders" className="flex-none px-3" data-test="tab-orders">
                    {t(`${D}.tabs.orders`)}
                </TabsTrigger>
            </TabsList>
        </Tabs>
    );

    return (
        <AdminLayout title={name} subtitle={other !== '' && other !== name ? other : t(`${D}.title`)}>
            <div className="grid min-w-0 gap-6">
                {tabs}
                <FormError />
                {page.deliveryMode === 'CARRIERS' ? <Note data-test="not-used">{t(`${D}.form.not_used`)}</Note> : null}
                {page.mayManage ? null : <Note variant="secondary" data-test="read-only">{t(`${D}.form.read_only`)}</Note>}

                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        checks.submit(submit);
                    }}
                    className="grid gap-6"
                >
                    <fieldset disabled={!page.mayManage} className="grid min-w-0 gap-6">
                        <Card>
                            <CardContent className="grid gap-6 pt-6">
                                <FieldSet className="min-w-0 gap-3" data-test="emails">
                                    <FieldLegend variant="label">{t(`${D}.form.emails`)}</FieldLegend>
                                    <FieldDescription>{t(`${D}.form.emails_help`)}</FieldDescription>
                                    <div className="grid gap-4 sm:grid-cols-3">
                                        {form.data.emails.map((email, at) => (
                                            <TextField
                                                key={at}
                                                id={`email_${at}`}
                                                type="email"
                                                dir="ltr"
                                                autoComplete="off"
                                                label={t(`${D}.form.email`, { number: at + 1 })}
                                                value={email}
                                                onChange={(event) => form.setData('emails', form.data.emails.map((each, i) => (i === at ? event.target.value : each)) as Form['emails'])}
                                                check={checks.box(`email_${at}`, at === 0 ? errors.emails : undefined)}
                                                data-test={`email_${at}`}
                                            />
                                        ))}
                                    </div>
                                </FieldSet>

                                <FieldSet className="min-w-0 gap-3">
                                    <FieldLegend variant="label">{t(`${D}.form.language`)}</FieldLegend>
                                    <RadioGroup value={form.data.email_locale} onValueChange={(value) => form.setData('email_locale', value)} className="flex flex-wrap gap-4">
                                        {(['ar', 'en'] as const).map((each) => (
                                            <Field key={each} orientation="horizontal" className="w-auto">
                                                <RadioGroupItem value={each} id={`email_locale-${each}`} data-test={`email_locale-${each}`} />
                                                <FieldLabel htmlFor={`email_locale-${each}`} className="font-medium">
                                                    {t(`${D}.language.${each}`)}
                                                </FieldLabel>
                                            </Field>
                                        ))}
                                    </RadioGroup>
                                    {errors.email_locale ? <FieldError>{errors.email_locale}</FieldError> : null}
                                </FieldSet>

                                <Field orientation="horizontal" className="items-start">
                                    <Switch id="active" checked={form.data.active} onCheckedChange={(on) => form.setData('active', on)} data-test="active" />
                                    <div className="grid gap-1">
                                        <FieldLabel htmlFor="active" className="font-medium">
                                            {t(`${D}.form.active`)}
                                        </FieldLabel>
                                        <FieldDescription>{t(`${D}.form.active_help`)}</FieldDescription>
                                    </div>
                                </Field>

                                <div className="grid gap-1" data-test="phones">
                                    <span className="text-label-14 text-foreground">{t(`${D}.form.phones`)}</span>
                                    {page.phones.length === 0 ? (
                                        <span className="text-copy-14 text-muted-foreground">{t(`${D}.form.no_phone`)}</span>
                                    ) : (
                                        page.phones.map((phone) => (
                                            <bdi key={phone} dir="ltr" className="text-copy-14 tabular-nums">
                                                {phone}
                                            </bdi>
                                        ))
                                    )}
                                </div>

                                <TextareaField
                                    id="notes"
                                    rows={3}
                                    label={t(`${D}.form.notes`)}
                                    helper={t(`${D}.form.notes_help`)}
                                    value={form.data.notes}
                                    onChange={(event) => form.setData('notes', event.target.value)}
                                    check={checks.box('notes', errors.notes)}
                                    data-test="notes"
                                />
                            </CardContent>
                        </Card>

                        <Card data-test="areas">
                            <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                                <div className="grid gap-1">
                                    <CardTitle className="text-heading-16 text-foreground">{t(`${D}.areas.title`)}</CardTitle>
                                    <p className="text-copy-13 text-muted-foreground">{t(`${D}.areas.help`)}</p>
                                </div>
                                {page.mayManage ? (
                                    <Button type="button" variant="outline" size="sm" onClick={() => setEditing('new')} data-test="add-areas">
                                        {t(`${D}.areas.add`)}
                                    </Button>
                                ) : null}
                            </CardHeader>
                            <CardContent className="grid gap-4">
                                {form.data.groups.length === 0 ? <p className="text-copy-14 text-muted-foreground">{t(`${D}.areas.none`)}</p> : null}
                                {form.data.groups.map((group) => (
                                    <div key={group.key} className="grid gap-2 rounded-md border border-border p-3" data-test="area-group">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span className="text-label-14 text-foreground" data-test="area-group-fee">
                                                {group.fee.trim() === '' ? t(`${D}.areas.agreed`) : t(`${D}.areas.fee`, { amount: `${group.fee} ${page.currency}` })}
                                            </span>
                                            {page.mayManage ? (
                                                <span className="flex gap-2">
                                                    <Button type="button" variant="ghost" size="sm" onClick={() => setEditing(group)} data-test="edit-area-group">
                                                        {t(`${D}.areas.edit`)}
                                                    </Button>
                                                    <Button type="button" variant="ghost" size="sm" onClick={() => form.setData('groups', form.data.groups.filter((each) => each.key !== group.key))} data-test="remove-area-group">
                                                        {t(`${D}.areas.remove`)}
                                                    </Button>
                                                </span>
                                            ) : null}
                                        </div>
                                        <PlaceChips places={group.places} />
                                    </div>
                                ))}
                                {errors.areas ? <FieldError data-test="areas-error">{errors.areas}</FieldError> : null}
                            </CardContent>
                        </Card>
                    </fieldset>

                    {page.mayManage ? (
                        <div>
                            <ActionButton type="submit" loading={form.processing} data-test="save-dealership">
                                {t(`${D}.form.save`)}
                            </ActionButton>
                        </div>
                    ) : null}
                </form>

                {page.money === null ? null : <MoneyBlock money={page.money} storeCode={page.storeCode} locale={locale} />}
            </div>

            {editing !== null ? (
                <Suspense fallback={null}>
                    <AreasDialog
                        group={editing === 'new' ? null : editing}
                        groups={form.data.groups}
                        countries={page.countries}
                        storeCode={page.storeCode}
                        currency={page.currency}
                        decimals={page.decimals}
                        onDone={place}
                        onOpenChange={(open) => (open ? undefined : setEditing(null))}
                    />
                </Suspense>
            ) : null}
        </AdminLayout>
    );
}
