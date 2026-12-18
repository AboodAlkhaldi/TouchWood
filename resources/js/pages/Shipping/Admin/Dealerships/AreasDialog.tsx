import { useEffect, useMemo, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { IconChevronRight } from '@tabler/icons-react';
import { ActionButton } from '@/components/ActionButton';
import { PanelDialog } from '@/components/PanelDialog';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { figure } from '@/lib/digits';
import { useTranslator } from '@/lib/t';
import type { CountryOptionData, PickPlaceData, PricePlaceData } from '@/types/generated/Modules/Shipping/Presentation/Http/Resource';
import type { SharedProps } from '@/types/page';
import { AmountBox, amountProblem, PRICE_MAX } from '../Carriers/amount';
import { P, PlaceChip } from '../Carriers/prices';
import { D, LIST } from './note';

/*
| A dealership's areas with one delivery fee (changes-2026-12.md §3.3): a module of its own, loaded when it is first opened.
| The fee - optional: empty is "agreed with the dealership" (R2-6 (a)) - then the areas with the carriers' place picker, one
| level at a time with a trail (shipping.md §4.1 part 2, R3): the store's countries when it ships to more than one, a
| country's governorates, a governorate's cities - never districts. Ticking a governorate serves it whole. An area in
| another of this dealership's fees moves here. Nothing is sent from here: the Orders tab's Save sends the whole order side,
| and refuses an area another dealership serves, naming it.
*/

export type AreaGroup = { key: string; fee: string; places: PricePlaceData[] };

type Level = { kind: 'countries' } | { kind: 'country'; code: string; name: string } | { kind: 'region'; id: string; name: string; country: { code: string; name: string } };

type List = PickPlaceData[] | 'loading' | 'failed';

export function AreasDialog({
    group,
    groups,
    countries,
    storeCode,
    currency,
    decimals,
    onDone,
    onOpenChange,
}: {
    group: AreaGroup | null;
    groups: AreaGroup[];
    countries: CountryOptionData[];
    storeCode: string;
    currency: string;
    decimals: number;
    onDone: (fee: string, places: PricePlaceData[]) => void;
    onOpenChange: (open: boolean) => void;
}) {
    const t = useTranslator();
    const { locale } = usePage<SharedProps>().props;
    const [fee, setFee] = useState(group?.fee ?? '');
    const [picked, setPicked] = useState(() => new Map((group?.places ?? []).map((place) => [place.id, place])));
    const [level, setLevel] = useState<Level>(() => (countries.length === 1 ? { kind: 'country', code: countries[0]?.code ?? '', name: countries[0]?.name ?? '' } : { kind: 'countries' }));
    const [lists, setLists] = useState<Record<string, List>>({});
    const [filter, setFilter] = useState('');
    const [pressed, setPressed] = useState(false);

    // This dealership's other fees, by place: ticking one of their places moves it here.
    const elsewhere = useMemo(() => {
        const map = new Set<string>();

        for (const each of groups) {
            if (each.key !== group?.key) {
                each.places.forEach((place) => map.add(place.id));
            }
        }

        return map;
    }, [groups, group?.key]);

    const key = level.kind === 'countries' ? 'countries' : level.kind === 'country' ? `country:${level.code}` : `region:${level.id}`;
    const list: List | undefined = level.kind === 'countries' ? countries.map((country) => ({ id: country.code, name: country.name, otherName: country.name })) : lists[key];

    useEffect(() => {
        if (level.kind === 'countries' || lists[key] !== undefined) {
            return;
        }

        setLists((all) => ({ ...all, [key]: 'loading' }));
        const query = new URLSearchParams({ store: storeCode, country: level.kind === 'country' ? level.code : level.country.code, ...(level.kind === 'region' ? { region: level.id } : {}) });
        fetch(`${LIST}/places?${query.toString()}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
            .then((response) => (response.ok ? (response.json() as Promise<PickPlaceData[]>) : Promise.reject(new Error(String(response.status)))))
            .then((places) => setLists((all) => ({ ...all, [key]: places })))
            .catch(() => setLists((all) => ({ ...all, [key]: 'failed' })));
    }, [key, lists, level, storeCode]);

    const problem = amountProblem(fee, decimals, PRICE_MAX, t);
    const nothing = picked.size === 0;

    function asPlace(row: PickPlaceData): PricePlaceData {
        return { id: row.id, kind: level.kind === 'region' ? 'CITY' : 'REGION', name: row.name, under: level.kind === 'region' ? level.name : null, retired: false };
    }

    function toggle(place: PricePlaceData, on: boolean) {
        setPicked((all) => {
            const next = new Map(all);

            if (on) {
                next.set(place.id, place);
            } else {
                next.delete(place.id);
            }

            return next;
        });
    }

    function open(row: PickPlaceData) {
        setFilter('');
        setLevel(level.kind === 'countries' ? { kind: 'country', code: row.id, name: row.name } : { kind: 'region', id: row.id, name: row.name, country: level.kind === 'country' ? { code: level.code, name: level.name } : level.country });
    }

    const rows = Array.isArray(list) ? list.filter((row) => filter.trim() === '' || `${row.name} ${row.otherName}`.toLocaleLowerCase().includes(filter.trim().toLocaleLowerCase())) : [];
    const regionPlace: PricePlaceData | null = level.kind === 'region' ? { id: level.id, kind: 'REGION', name: level.name, under: null, retired: false } : null;
    const country = level.kind === 'countries' ? null : level.kind === 'country' ? { code: level.code, name: level.name } : level.country;

    return (
        <PanelDialog
            wide
            open
            onOpenChange={onOpenChange}
            title={t(`${D}.areas.dialog_title`)}
            description={t(`${D}.areas.dialog_body`)}
            busy={false}
            confirm={
                <ActionButton
                    onClick={() => {
                        setPressed(true);

                        if (problem === null && !nothing) {
                            onDone(fee.trim(), [...picked.values()]);
                        }
                    }}
                    data-test="confirm-areas"
                >
                    {t(`${D}.areas.done`)}
                </ActionButton>
            }
        >
            <div className="grid gap-4">
                <AmountBox
                    id="area-fee"
                    label={`${t(`${D}.areas.fee_label`)} (${t(`${D}.areas.fee_optional`)})`}
                    currency={currency}
                    value={fee}
                    onChange={setFee}
                    error={pressed ? problem : null}
                    helper={t(`${D}.areas.fee_help`, { currency })}
                />

                <section aria-labelledby="areas-places-title" className="grid gap-3">
                    <h3 id="areas-places-title" className="text-label-14 text-foreground">
                        {t(`${D}.areas.title`)}
                    </h3>

                    <nav aria-label={t(`${D}.areas.title`)} className="flex flex-wrap items-center gap-1 text-copy-14" data-test="areas-trail">
                        {countries.length > 1 ? (
                            <Button type="button" variant="link" size="sm" className="px-0" onClick={() => setLevel({ kind: 'countries' })} aria-current={level.kind === 'countries' ? 'page' : undefined}>
                                {t(`${D}.areas.title`)}
                            </Button>
                        ) : null}
                        {country !== null ? (
                            <>
                                {countries.length > 1 ? <IconChevronRight className="size-3.5 rtl:rotate-180" aria-hidden="true" /> : null}
                                <Button type="button" variant="link" size="sm" className="px-0" onClick={() => setLevel({ kind: 'country', ...country })} aria-current={level.kind === 'country' ? 'page' : undefined}>
                                    {country.name}
                                </Button>
                            </>
                        ) : null}
                        {level.kind === 'region' ? (
                            <>
                                <IconChevronRight className="size-3.5 rtl:rotate-180" aria-hidden="true" />
                                <span aria-current="page">{level.name}</span>
                            </>
                        ) : null}
                    </nav>

                    <div className="flex flex-wrap items-center gap-2">
                        <Input value={filter} onChange={(event) => setFilter(event.target.value)} placeholder={t(`${P}.picker.filter`)} aria-label={t(`${P}.picker.filter_label`)} className="max-w-56" data-test="areas-filter" />
                        {regionPlace !== null ? (
                            <Button type="button" variant="outline" size="sm" disabled={picked.has(regionPlace.id)} onClick={() => toggle(regionPlace, true)} data-test="select-region">
                                {t(`${D}.areas.select_level`, { name: regionPlace.name })}
                            </Button>
                        ) : null}
                    </div>

                    <div className="max-h-72 overflow-y-auto rounded-md border border-border" data-test="areas-list">
                        {list === undefined || list === 'loading' ? (
                            <p className="flex items-center gap-2 p-3 text-copy-14 text-muted-foreground" role="status">
                                <Spinner aria-hidden="true" />
                                {t(`${P}.picker.loading`)}
                            </p>
                        ) : list === 'failed' ? (
                            <div className="flex flex-wrap items-center gap-2 p-3">
                                <span className="text-copy-14 text-red-900">{t(`${P}.picker.failed`)}</span>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        setLists((all) => {
                                            const next = { ...all };
                                            delete next[key];

                                            return next;
                                        })
                                    }
                                >
                                    {t(`${P}.picker.try_again`)}
                                </Button>
                            </div>
                        ) : rows.length === 0 ? (
                            <p className="p-3 text-copy-14 text-muted-foreground">{filter.trim() === '' ? t(`${P}.picker.empty_level`) : t(`${P}.picker.no_match`, { query: filter.trim() })}</p>
                        ) : (
                            <ul className="divide-y divide-border">
                                {rows.map((row) => {
                                    const place = asPlace(row);
                                    const id = `area-${row.id}`;

                                    return (
                                        <li key={row.id} className="flex items-center gap-3 px-3 py-2" data-test={`area-row-${row.id}`}>
                                            {level.kind === 'countries' ? null : <Checkbox id={id} checked={picked.has(row.id)} onCheckedChange={(on) => toggle(place, on === true)} data-test={`area-${row.id}`} />}
                                            <label htmlFor={level.kind === 'countries' ? undefined : id} className="grid min-w-0 flex-1 gap-0.5">
                                                <span className="truncate text-copy-14 text-foreground">{row.name}</span>
                                                <span className="truncate text-label-12 text-muted-foreground">
                                                    {[row.otherName !== row.name ? row.otherName : null, elsewhere.has(row.id) ? t(`${D}.areas.other_group`) : null].filter(Boolean).join(' · ')}
                                                </span>
                                            </label>
                                            {level.kind !== 'region' ? (
                                                <Button type="button" variant="ghost" size="icon-sm" aria-label={t(`${P}.picker.open`, { name: row.name })} onClick={() => open(row)} data-test={`open-${row.id}`}>
                                                    <IconChevronRight className="rtl:rotate-180" aria-hidden="true" />
                                                </Button>
                                            ) : null}
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </div>

                    <div className="grid gap-2" data-test="areas-picked">
                        <p className="text-copy-13 text-muted-foreground">{t(`${D}.areas.count`, { count: figure(locale, picked.size) })}</p>
                        <div className="flex flex-wrap gap-1.5">
                            {[...picked.values()].map((place) => (
                                <PlaceChip key={place.id} place={place} onRemove={() => toggle(place, false)} />
                            ))}
                        </div>
                        {pressed && nothing ? (
                            <p className="text-copy-13 text-red-900" role="alert">
                                {t(`${D}.areas.nothing`)}
                            </p>
                        ) : null}
                    </div>
                </section>
            </div>
        </PanelDialog>
    );
}

