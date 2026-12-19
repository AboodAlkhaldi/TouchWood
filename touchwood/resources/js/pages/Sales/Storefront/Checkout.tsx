import { Suspense, useRef, useState, type ReactNode, type RefObject } from 'react';
import { Link, router } from '@inertiajs/react';
import { ActionButton } from '@/components/ActionButton';
import { TextField } from '@/components/Fields';
import { FormError } from '@/components/FormError';
import { Money } from '@/components/Money';
import { Note } from '@/components/Note';
import { CopyButton } from '@/components/geist-only/CopyButton';
import { ClosedStore, PaymentBlock, PaymentInTheWay } from '@/components/sales/payment/lazy';
import { plural, useLocale } from '@/components/sales/shop';
import { PolicySentence } from '@/components/shop/PolicySentence';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { StorefrontLayout } from '@/layouts/StorefrontLayout';
import { isolate } from '@/lib/bidi';
import { figure, toLatinDigits } from '@/lib/digits';
import { useLink } from '@/lib/routes';
import { useTranslator } from '@/lib/t';
import type { CheckoutCarrierData, CheckoutPage, CheckoutTryData } from '@/types/generated/Modules/Sales/Presentation/Http/Resource';
import type { MoneyData } from '@/types/generated/Modules/Platform/Public/Dto';

/*
| S5 - checkout (sales.md §4.1), one page (R1-18) whose quote is worked out again each time something on it
| changes: the delivery address (the default first, R1-19); the coupon as the cart left it, applied or refused
| with its reason, and "Use my points" with a box to use fewer (R1-20); the way to pay - the ways the store's switches
| offer the account, the first picked for everyone: Online, else Bank transfer, else Staff contact (changes-2026-12.md
| §1.2, replacing R2-13 and R2-14); Staff contact alone is told staff will be in touch; a bank transfer with the
| store's details to copy (R1-24); the summary with the lines that hold something (R2-15), the gift at 0.00,
| the points earned and, once, that prices exclude VAT (R2-1). Place Order sends the quote; pressed twice it
| places once (§1.3). A changed quote comes back here with its new totals and why (R1-21, R1-22). Delivery (§4.3):
| the carriers serving the address, the cheapest first; none serving it, a fee staff confirm; another store's
| country, a way there and no quote. Paying online (payments.md §4.2): its form in the Payment card, Pay where Place
| Order is, everything else locked from Pay until the answer; loaded only on a page that pays, for the page's budget.
| The terms (flags-2026-11.md S3.3): a required tick above Place Order or Pay naming the store's Terms and Conditions and
| its Returns and Refunds policy, each opening in a new tab; a store without published terms shows why no order can be
| placed where the button would be. The server refuses either way whatever the page sends.
*/

const W = 'sales::shop_checkout';
const P = 'sales::shop_payment';

type Online = { ready: boolean; locked: boolean; failed: boolean };

type Choice = { address?: string | null; points?: boolean; asked?: number | null; way?: string | null; carrier?: string | null };

export default function Checkout(page: CheckoutPage) {
    const t = useTranslator();
    const link = useLink();
    const [choosing, setBusy] = useState(false);
    const [online, setOnline] = useState<Online>({ ready: false, locked: false, failed: false });
    const [closed, setClosed] = useState<CheckoutTryData | null>(null);
    const pressPay = useRef<(() => void) | null>(null);
    // The terms' tick, for the terms shown: the Summary shows it, and Pay's hand-over (the form's own wallet buttons too)
    // reads it. Ticked for these versions only - new terms from the server (a refusal reloads them) clear it (S3.3).
    const shown = shownTermsOf(page);
    const [tickedFor, setTickedFor] = useState<string | null>(null);
    const agreed = tickedFor === shown.key;
    const ticked = useRef(false);
    ticked.current = agreed;
    const busy = choosing || online.locked;
    // Each choice worked out again by the server, kept in the address so a reload keeps it.
    const choose = (next: Choice) => {
        // The carrier the customer asked for, not the cheapest picked for them: it stays while it serves the address (E4).
        const carrier = page.carrierChanged ? null : new URLSearchParams(window.location.search).get('carrier');
        const now = { address: page.addressId, points: page.usePoints, asked: page.pointsAsked, way: page.ways.length > 1 ? page.way : null, carrier, ...next };
        const query: Record<string, string> = {};

        if (now.address) query.address = now.address;
        if (now.points) query.points = '1';
        if (now.points && now.asked !== null && now.asked !== undefined) query.asked = String(now.asked);
        if (now.way) query.way = now.way;
        if (now.carrier) query.carrier = now.carrier;

        router.get(link('storefront.sales.checkout'), query, { preserveScroll: true, replace: true, onStart: () => setBusy(true), onFinish: () => setBusy(false) });
    };

    if (closed !== null) {
        return (
            <Suspense fallback={null}>
                <ClosedStore view={closed} />
            </Suspense>
        );
    }

    return (
        <StorefrontLayout title={t(`${W}.title`)}>
            <div className="grid grid-cols-[minmax(0,1fr)] gap-6">
                <h1 className="text-heading-24 text-foreground">{t(`${W}.title`)}</h1>
                <FormError />
                {page.testMode ? (
                    <Note variant="warning" label={t(`${P}.test_label`)} data-test="payment-test-note">
                        {t(`${P}.test_note`)}
                    </Note>
                ) : null}
                {page.payment === null ? null : (
                    <Suspense fallback={null}>
                        <PaymentInTheWay payment={page.payment} onClosed={setClosed} />
                    </Suspense>
                )}
                <div className="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                    <div className="grid min-w-0 content-start gap-4">
                        {/* Locked from Pay until the answer (Q3), so nothing can leave the page or change the quote. */}
                        <div inert={online.locked} className="grid min-w-0 content-start gap-4">
                            <Addresses page={page} busy={busy} choose={choose} />
                            {page.quoteId === null ? null : (
                                <>
                                    <Delivery page={page} busy={busy} choose={choose} />
                                    <CouponAndPoints page={page} busy={busy} choose={choose} />
                                </>
                            )}
                        </div>
                        {page.quoteId === null ? null : <WayToPay page={page} busy={busy} choose={choose} press={pressPay} agreed={ticked} shown={shown.sent} onOnline={setOnline} onClosed={setClosed} />}
                    </div>
                    {page.quoteId === null ? null : <Summary page={page} busy={choosing} online={online} press={pressPay} agreed={agreed} shown={shown.sent} onAgreed={(on) => setTickedFor(on ? shown.key : null)} />}
                </div>
            </div>
        </StorefrontLayout>
    );
}

type Part = { page: CheckoutPage; busy: boolean; choose: (next: Choice) => void };

type ShownTerms = Record<string, string | number | null>;

/** The terms the page shows beside its tick, as sent back with it (owner, 2026-11-20: "stop and re-tick"), and their key. */
function shownTermsOf(page: CheckoutPage): { key: string; sent: ShownTerms } {
    const sent = { terms_id: page.terms?.policyId ?? null, terms_version: page.terms?.version ?? null, returns_id: page.returns?.policyId ?? null, returns_version: page.returns?.version ?? null };

    return { key: Object.values(sent).join(':'), sent };
}

function Section({ title, test, children }: { title: string; test: string; children: ReactNode }) {
    return (
        <Card className="gap-3 py-4" data-test={test}>
            <CardHeader className="px-4">
                <CardTitle>
                    <h2 className="text-heading-16 text-foreground">{title}</h2>
                </CardTitle>
            </CardHeader>
            <CardContent className="grid gap-3 px-4">{children}</CardContent>
        </Card>
    );
}

function Addresses({ page, busy, choose }: Part) {
    const t = useTranslator();
    const link = useLink();
    const manage = link('storefront.account', { tab: 'addresses' });

    return (
        <Section title={t(`${W}.address.title`)} test="checkout-address">
            {page.addresses.length === 0 ? (
                <p className="text-copy-14 text-muted-foreground">{t(`${W}.address.none`)}</p>
            ) : (
                <RadioGroup value={page.addressId ?? ''} onValueChange={(address) => choose({ address })} disabled={busy} className="grid gap-2" aria-label={t(`${W}.address.title`)}>
                    {page.addresses.map((address) => (
                        <Label key={address.id} htmlFor={`address-${address.id}`} className="bg-card rounded-xl shadow-border-small flex cursor-pointer items-start gap-3 p-3 font-medium has-[[data-disabled]]:cursor-not-allowed" data-test={`address-${address.id}`}>
                            <RadioGroupItem id={`address-${address.id}`} value={address.id} disabled={!address.isComplete} className="mt-0.5" />
                            <span className="grid min-w-0 gap-0.5">
                                <span className="flex flex-wrap items-center gap-2 text-label-14 text-foreground">
                                    <bdi>{address.label}</bdi>
                                    {address.isDefault ? <Badge variant="outline">{t(`${W}.address.default`)}</Badge> : null}
                                </span>
                                <span className="text-copy-13 text-muted-foreground">
                                    <bdi>{address.recipientName}</bdi>
                                </span>
                                <span className="text-copy-13 whitespace-pre-line text-muted-foreground">{address.formatted}</span>
                                {address.isComplete ? null : <span className="text-copy-13 text-foreground">{t(`${W}.address.incomplete`)}</span>}
                            </span>
                        </Label>
                    ))}
                </RadioGroup>
            )}
            {/* The courier calls the account's verified phone, whichever address is chosen (access.md amendment 89). */}
            {page.phone === null ? null : (
                <p className="text-copy-13 text-muted-foreground" data-test="checkout-phone">
                    {t(`${W}.address.account_phone`)}:{' '}
                    <bdi dir="ltr" className="tabular-nums">
                        {page.phone}
                    </bdi>
                </p>
            )}
            {page.otherStore === null ? null : (
                <div className="grid gap-1 rounded-md bg-gray-100 p-3 text-copy-14" data-test="other-store">
                    <p className="text-foreground">{t(`${W}.delivery.other_store`, { store: isolate(page.otherStore.name) })}</p>
                    <a href={page.otherStore.url} className="w-fit text-foreground underline underline-offset-4" data-test="other-store-link">
                        {t(`${W}.delivery.other_link`, { store: isolate(page.otherStore.name) })}
                    </a>
                    <p className="text-copy-13 text-muted-foreground">{t(`${W}.delivery.other_cart`)}</p>
                </div>
            )}
            <Link href={manage} className="text-copy-14 text-foreground underline underline-offset-4" data-test="manage-addresses">
                {page.addresses.length === 0 ? t(`${W}.address.add`) : t(`${W}.address.manage`)}
            </Link>
        </Section>
    );
}

/** A carrier's logo if it has one, its name, and its fee for this order: Free when free shipping made it 0 (E3). */
function CarrierLine({ carrier }: { carrier: CheckoutCarrierData }) {
    const t = useTranslator();

    return (
        <span className="flex min-w-0 flex-1 items-center justify-between gap-3">
            <span className="flex min-w-0 items-center gap-2">
                {carrier.logoUrl === null ? null : <img src={carrier.logoUrl} alt="" loading="lazy" className="h-6 w-auto max-w-16 shrink-0 object-contain" />}
                <bdi className="min-w-0 text-copy-14 break-words text-foreground">{carrier.name}</bdi>
            </span>
            {carrier.free || carrier.fee.minor === 0 ? <span className="shrink-0 text-label-14 text-foreground">{t(`${W}.delivery.free`)}</span> : <Money value={carrier.fee} className="shrink-0 text-label-14 text-foreground" />}
        </span>
    );
}

/** The carriers serving the address (§4.3): radios for two or more (the cheapest picked first), one with nothing to choose (E2), none: a fee staff confirm. */
function Delivery({ page, busy, choose }: Part) {
    const t = useTranslator();
    const [only] = page.carriers;
    const dealership = page.dealership;

    // A dealerships store (changes-2026-12.md §3.4): the dealership chosen by the address's area, its phones and its fee - or to be arranged.
    if (dealership !== null) {
        return (
            <Section title={t(`${W}.delivery.title`)} test="checkout-delivery">
                <p className="text-copy-14 text-foreground" data-test="delivery-dealership">
                    {dealership.name === null ? t(`${W}.delivery.to_arrange`) : t(`${W}.delivery.dealership`, { name: isolate(dealership.name) })}
                </p>
                {dealership.phones.length > 0 ? (
                    <p className="text-copy-13 text-muted-foreground">
                        {t(`${W}.delivery.dealership_phone`)}: <bdi dir="ltr">{dealership.phones.join(' · ')}</bdi>
                    </p>
                ) : null}
                {dealership.feeAgreed ? <p className="text-copy-13 text-muted-foreground">{t(`${W}.delivery.fee_agreed`)}</p> : null}
                {dealership.paysDealership ? <p className="text-copy-13 text-muted-foreground">{t(`${W}.delivery.pays_dealership`)}</p> : null}
            </Section>
        );
    }

    if (!page.shippingPending && only === undefined) {
        return null;
    }

    return (
        <Section title={t(`${W}.delivery.title`)} test="checkout-delivery">
            {page.carrierChanged ? (
                <p role="status" className="text-copy-13 text-foreground" data-test="carrier-changed">
                    {t(`${W}.delivery.changed`)}
                </p>
            ) : null}
            {page.shippingPending ? (
                <p className="text-copy-14 text-foreground" data-test="delivery-pending">
                    {t(`${W}.delivery.none`)}
                </p>
            ) : page.carriers.length === 1 && only !== undefined ? (
                <div className="bg-card rounded-xl shadow-border-small flex items-center p-3" data-test={`carrier-${only.id}`}>
                    <CarrierLine carrier={only} />
                </div>
            ) : (
                <RadioGroup value={page.carrierId ?? ''} onValueChange={(carrier) => choose({ carrier })} disabled={busy} className="grid gap-2" aria-label={t(`${W}.delivery.title`)}>
                    {page.carriers.map((carrier) => (
                        <Label key={carrier.id} htmlFor={`carrier-${carrier.id}`} className="bg-card rounded-xl shadow-border-small flex cursor-pointer items-center gap-3 p-3 font-medium" data-test={`carrier-${carrier.id}`}>
                            <RadioGroupItem id={`carrier-${carrier.id}`} value={carrier.id} />
                            <CarrierLine carrier={carrier} />
                        </Label>
                    ))}
                </RadioGroup>
            )}
        </Section>
    );
}

function CouponAndPoints({ page, busy, choose }: Part) {
    const t = useTranslator();
    const locale = useLocale();
    const link = useLink();
    const [asked, setAsked] = useState(page.pointsAsked === null ? '' : String(page.pointsAsked));

    return (
        <Section title={`${t(`${W}.coupon.title`)} · ${t(`${W}.points.title`)}`} test="checkout-discounts">
            <div className="grid gap-1 text-copy-14" data-test="checkout-coupon">
                {page.couponCode === null ? (
                    <p className="text-muted-foreground">{t(`${W}.coupon.none`)}</p>
                ) : page.couponRefusal === null ? (
                    <p className="text-foreground">
                        <bdi className="text-label-14">{page.couponCode}</bdi> · {t(`${W}.coupon.applied_short`)}
                        {page.couponName === null ? null : <span className="text-muted-foreground"> · {page.couponName}</span>}
                    </p>
                ) : (
                    <p className="text-foreground">
                        <bdi className="text-label-14">{page.couponCode}</bdi> · {t(`${W}.coupon.refused_why`)} {t(`${W}.coupon.refusal.${page.couponRefusal}`)}
                    </p>
                )}
                {page.couponCode === null ? null : (
                    <Link href={link('storefront.sales.cart')} className="w-fit text-copy-13 text-muted-foreground underline underline-offset-4">
                        {t(`${W}.coupon.change`)}
                    </Link>
                )}
            </div>

            <div className="grid gap-2 border-t border-border pt-3" data-test="checkout-points">
                <Label className="flex items-center gap-2 font-medium">
                    <Checkbox checked={page.usePoints} disabled={busy} onCheckedChange={(on) => choose({ points: on === true, asked: null })} data-test="use-points" />
                    <span className="text-copy-14 text-foreground">{t(`${W}.points.use`)}</span>
                </Label>
                {page.usePoints && page.pointsRefusal !== null ? (
                    <p className="text-copy-13 text-foreground">
                        {t(`${W}.points.refused`)} {t(`${W}.points.refusal.${page.pointsRefusal}`)}
                    </p>
                ) : null}
                {page.usePoints && page.pointsUsed > 0 ? <p className="text-copy-13 text-muted-foreground">{t(`${W}.points.used`, { points: figure(locale, page.pointsUsed) })}</p> : null}
                {page.usePoints && page.pointsMode === 'PARTIAL' && page.pointsMostUsable > 0 ? (
                    <form
                        className="flex items-end gap-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            const typed = asked.trim();
                            // None, or 0: as many as allowed.
                            choose({ asked: typed === '' || Number(typed) === 0 ? null : Number(typed) });
                        }}
                    >
                        <TextField
                            id="points-asked"
                            className="min-w-0 flex-1"
                            inputMode="numeric"
                            dir="ltr"
                            inputClassName="tabular-nums"
                            label={t(`${W}.points.fewer`)}
                            helper={t(`${W}.points.fewer_helper`, { most: figure(locale, page.pointsMostUsable) })}
                            value={asked}
                            onChange={(event) => setAsked(toLatinDigits(event.target.value).replace(/[^0-9]/g, ''))}
                            data-test="points-asked"
                        />
                        <ActionButton type="submit" variant="outline" loading={busy} data-test="apply-points">
                            {t(`${W}.points.apply`)}
                        </ActionButton>
                    </form>
                ) : null}
            </div>
        </Section>
    );
}

function WayToPay({
    page,
    busy,
    choose,
    press,
    agreed,
    shown,
    onOnline,
    onClosed,
}: Part & { press: RefObject<(() => void) | null>; agreed: RefObject<boolean>; shown: ShownTerms; onOnline: (online: Online) => void; onClosed: (view: CheckoutTryData) => void }) {
    const t = useTranslator();

    return (
        <Section title={t(`${W}.way.title`)} test="checkout-way">
            {/* Staff contact alone is a line; a single Online or Bank transfer is still shown as the way picked. */}
            {page.ways.length === 0 || (page.ways.length === 1 && page.ways[0] === 'STAFF_CONTACT') ? (
                <p className="text-copy-14 text-foreground">{t(`${W}.way.contact`)}</p>
            ) : (
                <RadioGroup value={page.way ?? ''} onValueChange={(way) => choose({ way })} disabled={busy} className="grid gap-2" aria-label={t(`${W}.way.choose`)}>
                    {page.ways.map((way) => (
                        <Label key={way} htmlFor={`way-${way}`} className="bg-card rounded-xl shadow-border-small flex cursor-pointer items-center gap-3 p-3 font-medium" data-test={`way-${way}`}>
                            <RadioGroupItem id={`way-${way}`} value={way} />
                            <span className="text-copy-14 text-foreground">{t(`${W}.way.${way}`)}</span>
                        </Label>
                    ))}
                </RadioGroup>
            )}
            {page.way === 'BANK_TRANSFER' && page.bank !== null ? <Bank bank={page.bank} /> : null}
            {/* No form while the store takes no orders: it has no published terms (S3.3). */}
            {page.way === 'ONLINE' && page.payment === null && page.quoteId !== null && page.terms !== null ? (
                <Suspense fallback={<p className="text-copy-14 text-muted-foreground">{t(`${P}.loading`)}</p>}>
                    <PaymentBlock quoteId={page.quoteId} press={press} agreed={agreed} shown={shown} onState={onOnline} onClosed={onClosed} />
                </Suspense>
            ) : null}
        </Section>
    );
}

export function Bank({ bank }: { bank: NonNullable<CheckoutPage['bank']> }) {
    const t = useTranslator();
    const rows: [string, string, boolean][] = [
        [t(`${W}.way.iban`), bank.iban, true],
        [t(`${W}.way.bank_name`), bank.bank, false],
        [t(`${W}.way.holder`), bank.holder, false],
    ];

    return (
        <div className="grid gap-2 rounded-md bg-gray-100 p-3" data-test="bank-details">
            <p className="text-label-13 text-foreground">{t(`${W}.way.bank`)}</p>
            <dl className="grid gap-1.5 text-copy-14">
                {rows.map(([label, value, latin]) => (
                    <div key={label} className="flex min-w-0 items-center justify-between gap-2">
                        <dt className="shrink-0 text-muted-foreground">{label}</dt>
                        <dd className="flex min-w-0 items-center gap-1">
                            <bdi dir={latin ? 'ltr' : undefined} className={latin ? 'tabular-nums break-all' : 'break-words'}>
                                {value}
                            </bdi>
                            <CopyButton text={value} label={t(`${W}.way.copy`, { what: label })} />
                        </dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}

function Summary({
    page,
    busy,
    online,
    press,
    agreed,
    shown,
    onAgreed,
}: {
    page: CheckoutPage;
    busy: boolean;
    online: Online;
    press: RefObject<(() => void) | null>;
    agreed: boolean;
    shown: ShownTerms;
    onAgreed: (agreed: boolean) => void;
}) {
    const t = useTranslator();
    const locale = useLocale();
    const link = useLink();
    const [placing, setPlacing] = useState(false);
    // Pressed without the tick: said under it, and nothing sent (the server would refuse it too).
    const [untickedPress, setUntickedPress] = useState(false);
    // [label, amount, taken off]: a line with nothing in it is not shown (R2-15); shipping and VAT always are.
    const free = page.shipping !== null && page.shipping.minor === 0 ? t(`${W}.summary.free`) : page.shipping;
    const rows: [string, MoneyData | string | null, boolean][] = [
        [t(`${W}.summary.subtotal`), page.subtotal, false],
        [t(`${W}.summary.savings`), page.savings, true],
        [t(`${W}.summary.coupon`), page.coupon, true],
        [t(`${W}.summary.points`), page.points, true],
        // No carrier serves the address: the fee is to be set by staff (§9.5 #2).
        // A dealerships store: to be arranged, or the fee left to the dealership (changes-2026-12.md §3.4).
        [
            t(`${W}.summary.shipping`),
            page.dealership?.feeAgreed ? t(`${W}.summary.shipping_agreed`) : page.shippingPending ? t(page.dealership?.name === null ? `${W}.summary.shipping_to_arrange` : `${W}.summary.shipping_pending`) : free,
            false,
        ],
        [t(`${W}.summary.vat`, { rate: figure(locale, page.vatRateBasisPoints / 100) }), page.vat, false],
    ];
    const paying = page.way === 'ONLINE';
    const reason =
        page.addressId === null
            ? t(`${W}.summary.choose_address`)
            : page.way === null
              ? t(`${W}.summary.choose_way`)
              : page.payment !== null
                ? t(`${P}.pay_later`)
                : paying && !online.ready && !online.locked
                  ? t(online.failed ? `${P}.form_failed` : `${P}.loading`)
                  : undefined;

    return (
        <Card className="h-fit gap-3 py-4 lg:sticky lg:top-4" data-test="checkout-summary">
            <CardHeader className="px-4">
                <CardTitle>
                    <h2 className="text-heading-16 text-foreground">{t(`${W}.summary.title`)}</h2>
                </CardTitle>
            </CardHeader>
            <CardContent className="grid gap-3 px-4">
                <dl className="grid gap-1.5 text-copy-14">
                    {rows
                        .filter(([, value]) => value !== null)
                        .map(([label, value, minus]) => (
                            <div key={label} className="flex items-baseline justify-between gap-3">
                                <dt className="text-muted-foreground">{label}</dt>
                                <dd className="text-foreground">
                                    {minus ? <span aria-hidden="true">− </span> : null}
                                    {typeof value === 'string' ? value : <Money value={value as MoneyData} />}
                                </dd>
                            </div>
                        ))}
                    {page.gift === null || page.giftPrice === null ? null : (
                        <div className="flex items-baseline justify-between gap-3" data-test="summary-gift">
                            <dt className="text-muted-foreground">{t(`${W}.summary.gift`, { name: page.gift })}</dt>
                            <dd className="text-foreground">
                                <Money value={page.giftPrice} />
                            </dd>
                        </div>
                    )}
                    {page.total === null ? null : (
                        <div className="flex items-baseline justify-between gap-3 border-t border-border pt-2">
                            <dt className="text-label-14 text-foreground" data-test="summary-total-label">
                                {page.shippingPending ? t(`${W}.summary.total_before`) : t(`${W}.summary.total`)}
                            </dt>
                            <dd>
                                <Money value={page.total} className="text-heading-16 text-foreground" />
                            </dd>
                        </div>
                    )}
                </dl>
                {page.earns > 0 ? <p className="text-copy-13 text-muted-foreground">{plural(t, locale, `${W}.summary.earns`, page.earns)}</p> : null}
                <p className="text-copy-13 text-muted-foreground">{t(`${W}.summary.vat_note`)}</p>
                {page.terms === null ? (
                    // No published terms: no order, said where the button would be (S3.3).
                    <p role="status" className="rounded-md bg-gray-100 p-3 text-copy-14 text-foreground" data-test="terms-missing">
                        {t(`${W}.terms.missing`)}
                    </p>
                ) : (
                    <>
                        {/* An acknowledgment: a checkbox with its whole sentence (Geist's Checkbox rules), checked when Place Order is pressed. */}
                        <Field orientation="horizontal" data-invalid={untickedPress ? true : undefined}>
                            <Checkbox
                                id="terms"
                                data-test="terms"
                                checked={agreed}
                                disabled={online.locked}
                                onCheckedChange={(checked) => {
                                    onAgreed(checked === true);
                                    setUntickedPress(false);
                                }}
                                aria-invalid={untickedPress ? true : undefined}
                                aria-describedby={untickedPress ? 'terms-error' : undefined}
                                className="border-gray-700"
                            />
                            <FieldLabel htmlFor="terms" className="block text-copy-14 font-medium text-foreground" data-test="terms-sentence">
                                <PolicySentence
                                    text={page.returns === null ? t(`${W}.terms.agree_terms`) : t(`${W}.terms.agree_both`)}
                                    names={{
                                        terms: { label: t(`${W}.terms.terms`), href: page.terms.url, test: 'terms-link' },
                                        returns: { label: t(`${W}.terms.returns`), href: page.returns?.url ?? null, test: 'returns-link' },
                                    }}
                                />
                            </FieldLabel>
                        </Field>
                        {untickedPress ? (
                            <FieldError id="terms-error" data-test="terms-error">
                                {t(`${W}.terms.needed`)}
                            </FieldError>
                        ) : null}
                        <ActionButton
                            size="lg"
                            loading={placing || busy || online.locked}
                            // Grayed until the terms are ticked (owner, 2026-11-27), the reason read on a press; the step's own
                            // reason first. The online form's wallet buttons, its own, still read the tick when pressed.
                            disabledReason={reason ?? (agreed ? undefined : t(`${W}.terms.needed`))}
                            onClick={() => {
                                if (!agreed) {
                                    setUntickedPress(true);

                                    return;
                                }

                                if (paying) {
                                    press.current?.();

                                    return;
                                }

                                // The quote's id, the tick and the terms it was for, never an amount (handoff §2); the server places it
                                // once however often it is sent, and refuses terms other than the store's now.
                                router.post(link('storefront.sales.place'), { quote: page.quoteId, agreed: true, ...shown } as never, { preserveScroll: true, onStart: () => setPlacing(true), onFinish: () => setPlacing(false) });
                            }}
                            data-test={paying ? 'pay' : 'place-order'}
                        >
                            {/* The total isn't final while the fee is to be set (E6). */}
                            {paying ? t(`${P}.pay`, { total: page.total?.text ?? '' }) : page.shippingPending ? t(`${W}.summary.place_pending`) : t(`${W}.summary.place`, { total: page.total?.text ?? '' })}
                        </ActionButton>
                    </>
                )}
            </CardContent>
        </Card>
    );
}
