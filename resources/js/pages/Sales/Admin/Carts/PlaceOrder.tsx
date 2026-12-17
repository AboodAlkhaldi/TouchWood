import { useState } from "react";
import { router, useForm } from "@inertiajs/react";
import { ActionButton } from "@/components/ActionButton";
import { TextareaField } from "@/components/Fields";
import { FormError } from "@/components/FormError";
import { Money } from "@/components/Money";
import { Note } from "@/components/Note";
import { StoreOffBadge } from "@/components/StoreOffBadge";
import { CART_WORDS } from "@/components/sales/cart-actions";
import { Badge } from "@/components/ui/badge";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Checkbox } from "@/components/ui/checkbox";
import { Field, FieldError, FieldLabel } from "@/components/ui/field";
import { Label } from "@/components/ui/label";
import { RadioGroup, RadioGroupItem } from "@/components/ui/radio-group";
import { useLocale } from "@/components/promotions/parts";
import { AdminLayout } from "@/layouts/AdminLayout";
import { figure } from "@/lib/digits";
import { useLink } from "@/lib/routes";
import { useTranslator } from "@/lib/t";
import { useChecks } from "@/lib/use-checks";
import type { PlaceForCustomerPage } from "@/types/generated/Modules/Sales/Presentation/Http/Resource";

/*
| "Place an order" for a customer (changes-2026-12.md §4.3, owner 2026-12-17), opened from the Cart section of their page:
| the cart's lines as they are (staff never change them), one of the customer's saved addresses, the delivery the server
| quoted for it, a way to pay - Online is "send a pay-online link" - and a required note. Each blocker the customer has is
| a tick naming it when staff may pass it, else a refusal; the terms are confirmed by their own tick. Every choice is
| worked out again by the server (the quote); Place sends the quote's id, the ticks and the note, never an amount.
*/

const W = "sales::admin_place_order";

/** The note's most, as `PlacedByStaff::MOST` (P27). */
const NOTE_MOST = 500;

type Choice = {
    address?: string | null;
    carrier?: string | null;
    way?: string | null;
};

/** The tick that passes a blocker staff may pass (Q35, P28): the email not verified, else the waiting-orders limit. */
const tickOf = (code: string): "pass_email" | "pass_waiting" =>
    code === "EMAIL_NOT_VERIFIED" ? "pass_email" : "pass_waiting";

export default function PlaceOrder(page: PlaceForCustomerPage) {
    const t = useTranslator();
    const locale = useLocale();
    const link = useLink();
    const [choosing, setChoosing] = useState(false);
    const [pressed, setPressed] = useState(false);
    const form = useForm({
        note: "",
        pass_email: false,
        pass_waiting: false,
        terms_by_phone: false,
    });
    const checks = useChecks([
        {
            id: "note",
            label: t(`${W}.note.label`),
            value: form.data.note,
            rules: { required: true, length: { min: 1, max: NOTE_MOST } },
        },
    ]);
    const refused = page.blockers.filter((blocker) => !blocker.passable);
    const passable = page.blockers.filter((blocker) => blocker.passable);
    const unticked =
        passable.some((blocker) => !form.data[tickOf(blocker.code)]) ||
        !form.data.terms_by_phone;
    const mayPlace =
        page.quoteId !== null && refused.length === 0 && page.terms !== null;

    // Each choice worked out again by the server, kept in the address so a reload keeps it; the note and the ticks stay.
    const choose = (next: Choice) => {
        const now = {
            address: page.addressId,
            carrier: page.carrierId,
            way: page.way,
            ...next,
        };
        const query: Record<string, string> = { store: page.store.code };

        if (now.address) query.address = now.address;
        if (now.carrier) query.carrier = now.carrier;
        if (now.way) query.way = now.way;

        router.get(
            link("sales.admin.place-order", { customer: page.customerId }),
            query,
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
                onStart: () => setChoosing(true),
                onFinish: () => setChoosing(false),
            },
        );
    };

    const place = () => {
        setPressed(true);

        if (unticked) {
            return;
        }

        checks.submit(() => {
            form.transform((data) => ({
                ...data,
                store: page.storeId,
                quote: page.quoteId,
                // The terms the page showed beside the tick, refused when the store's are others now (owner, 2026-11-20).
                terms_id: page.terms?.policyId ?? null,
                terms_version: page.terms?.version ?? null,
                returns_id: page.returns?.policyId ?? null,
                returns_version: page.returns?.version ?? null,
            }));
            form.post(
                link("sales.admin.place-order.place", {
                    customer: page.customerId,
                }),
                { preserveScroll: true },
            );
        });
    };

    return (
        <AdminLayout
            title={t(`${W}.title`)}
            subtitle={t(`${W}.subtitle`, {
                name: page.customerName,
                store: page.store.name,
            })}
            breadcrumbs={[
                {
                    label: page.customerName,
                    href: `/admin/customers/${page.customerId}`,
                },
            ]}
        >
            <div className="grid grid-cols-[minmax(0,1fr)] gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)]">
                <div className="grid content-start gap-4">
                    <FormError />
                    {page.testMode ? (
                        <Note variant="warning" data-test="place-test">
                            {t(`${W}.test`)}
                        </Note>
                    ) : null}

                    <Card data-test="place-cart">
                        <CardHeader>
                            <CardTitle className="inline-flex items-center gap-1.5 text-heading-16">
                                {t(`${W}.cart.title`)}
                                {page.store.isActive ? null : <StoreOffBadge />}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3">
                            {page.cart === null ||
                            page.cart.lines.length === 0 ? (
                                <p
                                    className="text-copy-14 text-muted-foreground"
                                    data-test="place-cart-empty"
                                >
                                    {t(`${W}.cart.empty`)}
                                </p>
                            ) : (
                                <>
                                    <ul className="grid gap-2">
                                        {page.cart.lines.map((line) => (
                                            <li
                                                key={`${line.variantId}-${line.mode}`}
                                                className="flex flex-wrap items-baseline justify-between gap-2"
                                                data-test="place-line"
                                            >
                                                <span className="grid gap-0.5">
                                                    <span className="text-copy-14 text-foreground">
                                                        {line.name}
                                                    </span>
                                                    <span className="text-copy-13 text-muted-foreground">
                                                        <bdi dir="ltr">
                                                            {line.code}
                                                        </bdi>{" "}
                                                        ·{" "}
                                                        {t(
                                                            `${CART_WORDS}.mode.${line.mode}`,
                                                        )}{" "}
                                                        ·{" "}
                                                        {t(
                                                            `${CART_WORDS}.section.quantity`,
                                                        )}
                                                        :{" "}
                                                        <bdi dir="ltr">
                                                            {figure(
                                                                locale,
                                                                line.quantity,
                                                            )}
                                                        </bdi>
                                                    </span>
                                                </span>
                                                <span className="text-copy-14 text-foreground">
                                                    {line.total === null ? (
                                                        <span className="text-muted-foreground">
                                                            {t(
                                                                `${CART_WORDS}.section.unpriced`,
                                                            )}
                                                        </span>
                                                    ) : (
                                                        <Money
                                                            value={line.total}
                                                        />
                                                    )}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                    <p className="text-copy-13 text-muted-foreground">
                                        {t(`${W}.cart.as_is`)}
                                    </p>
                                </>
                            )}
                        </CardContent>
                    </Card>

                    <Card data-test="place-address">
                        <CardHeader>
                            <CardTitle className="text-heading-16">
                                {t(`${W}.address.title`)}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {page.addresses.length === 0 ? (
                                <p
                                    className="text-copy-14 text-muted-foreground"
                                    data-test="place-no-address"
                                >
                                    {t(`${W}.address.none`)}
                                </p>
                            ) : (
                                <RadioGroup
                                    value={page.addressId ?? ""}
                                    onValueChange={(address) =>
                                        choose({ address, carrier: null })
                                    }
                                    disabled={choosing}
                                    className="grid gap-2"
                                    aria-label={t(`${W}.address.title`)}
                                >
                                    {page.addresses.map((address) => (
                                        <div
                                            key={address.id}
                                            className="flex items-start gap-2"
                                        >
                                            <RadioGroupItem
                                                id={`address-${address.id}`}
                                                value={address.id}
                                                disabled={!address.isComplete}
                                                className="mt-0.5"
                                                data-test={`place-address-${address.id}`}
                                            />
                                            <Label
                                                htmlFor={`address-${address.id}`}
                                                className="grid gap-0.5"
                                            >
                                                <span className="inline-flex flex-wrap items-center gap-1.5 text-label-14 text-foreground">
                                                    {address.label}
                                                    {address.isDefault ? (
                                                        <Badge variant="secondary">
                                                            {t(
                                                                `${W}.address.default`,
                                                            )}
                                                        </Badge>
                                                    ) : null}
                                                    {address.isComplete ? null : (
                                                        <Badge variant="outline">
                                                            {t(
                                                                `${W}.address.incomplete`,
                                                            )}
                                                        </Badge>
                                                    )}
                                                </span>
                                                <span className="text-copy-13 text-muted-foreground">
                                                    {address.recipientName} ·{" "}
                                                    {address.formatted}
                                                </span>
                                            </Label>
                                        </div>
                                    ))}
                                </RadioGroup>
                            )}
                        </CardContent>
                    </Card>

                    {page.quoteId === null ? null : (
                        <>
                            <Card data-test="place-delivery">
                                <CardHeader>
                                    <CardTitle className="text-heading-16">
                                        {t(`${W}.delivery.title`)}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="grid gap-2">
                                    {page.dealership !== null ? (
                                        <div
                                            className="grid gap-1 text-copy-14 text-foreground"
                                            data-test="place-dealership"
                                        >
                                            <p>
                                                {page.dealership.name === null
                                                    ? t(
                                                          `${W}.delivery.to_arrange`,
                                                      )
                                                    : t(
                                                          `${W}.delivery.dealership`,
                                                          {
                                                              name: page
                                                                  .dealership
                                                                  .name,
                                                          },
                                                      )}
                                            </p>
                                            {page.dealership.phones.map(
                                                (phone) => (
                                                    <bdi
                                                        key={phone}
                                                        dir="ltr"
                                                        className="text-copy-13 text-muted-foreground"
                                                    >
                                                        {phone}
                                                    </bdi>
                                                ),
                                            )}
                                            {page.dealership.feeAgreed ? (
                                                <p className="text-copy-13 text-muted-foreground">
                                                    {t(
                                                        `${W}.delivery.fee_agreed`,
                                                    )}
                                                </p>
                                            ) : null}
                                            {page.dealership.paysDealership ? (
                                                <p className="text-copy-13 text-muted-foreground">
                                                    {t(
                                                        `${W}.delivery.pays_dealership`,
                                                    )}
                                                </p>
                                            ) : null}
                                        </div>
                                    ) : page.shippingPending ? (
                                        <p
                                            className="text-copy-14 text-muted-foreground"
                                            data-test="place-shipping-pending"
                                        >
                                            {t(`${W}.delivery.pending`)}
                                        </p>
                                    ) : (
                                        <RadioGroup
                                            value={page.carrierId ?? ""}
                                            onValueChange={(carrier) =>
                                                choose({ carrier })
                                            }
                                            disabled={choosing}
                                            className="grid gap-2"
                                            aria-label={t(
                                                `${W}.delivery.title`,
                                            )}
                                        >
                                            {page.carriers.map((carrier) => (
                                                <div
                                                    key={carrier.id}
                                                    className="flex items-center gap-2"
                                                >
                                                    <RadioGroupItem
                                                        id={`carrier-${carrier.id}`}
                                                        value={carrier.id}
                                                        data-test={`place-carrier-${carrier.id}`}
                                                    />
                                                    <Label
                                                        htmlFor={`carrier-${carrier.id}`}
                                                        className="flex flex-1 flex-wrap items-baseline justify-between gap-2"
                                                    >
                                                        <span className="text-copy-14 text-foreground">
                                                            {carrier.name}
                                                        </span>
                                                        <span className="text-copy-14 text-foreground">
                                                            {carrier.free ? (
                                                                t(
                                                                    `${W}.delivery.free`,
                                                                )
                                                            ) : (
                                                                <Money
                                                                    value={
                                                                        carrier.fee
                                                                    }
                                                                />
                                                            )}
                                                        </span>
                                                    </Label>
                                                </div>
                                            ))}
                                        </RadioGroup>
                                    )}
                                </CardContent>
                            </Card>

                            <Card data-test="place-way">
                                <CardHeader>
                                    <CardTitle className="text-heading-16">
                                        {t(`${W}.way.title`)}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="grid gap-2">
                                    <RadioGroup
                                        value={page.way ?? ""}
                                        onValueChange={(way) => choose({ way })}
                                        disabled={choosing}
                                        className="grid gap-2"
                                        aria-label={t(`${W}.way.title`)}
                                    >
                                        {page.ways.map((way) => (
                                            <div
                                                key={way}
                                                className="flex items-center gap-2"
                                            >
                                                <RadioGroupItem
                                                    id={`way-${way}`}
                                                    value={way}
                                                    data-test={`place-way-${way}`}
                                                />
                                                <Label
                                                    htmlFor={`way-${way}`}
                                                    className="text-copy-14 text-foreground"
                                                >
                                                    {t(`${W}.way.${way}`)}
                                                </Label>
                                            </div>
                                        ))}
                                    </RadioGroup>
                                    {page.way === "ONLINE" ? (
                                        <p className="text-copy-13 text-muted-foreground">
                                            {t(`${W}.way.ONLINE_hint`)}
                                        </p>
                                    ) : null}
                                </CardContent>
                            </Card>
                        </>
                    )}
                </div>

                <Card
                    className="content-start self-start"
                    data-test="place-summary"
                >
                    <CardHeader>
                        <CardTitle className="text-heading-16">
                            {t(`${W}.summary.title`)}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        {refused.length > 0 ? (
                            <Note
                                variant="error"
                                label={t(`${W}.blockers.refused`)}
                                data-test="place-refused"
                            >
                                <ul className="grid gap-1">
                                    {refused.map((blocker) => (
                                        <li
                                            key={blocker.code}
                                            data-test={`place-refused-${blocker.code}`}
                                        >
                                            {t(`${W}.blockers.${blocker.code}`)}
                                        </li>
                                    ))}
                                </ul>
                            </Note>
                        ) : null}
                        {page.refusal !== null && refused.length === 0 ? (
                            <Note
                                variant="error"
                                data-test="place-quote-refused"
                            >
                                {page.refusal}
                            </Note>
                        ) : null}

                        {page.total === null ? null : (
                            <dl className="grid gap-1.5 text-copy-14">
                                <div className="flex justify-between gap-2">
                                    <dt className="text-muted-foreground">
                                        {t(`${W}.summary.subtotal`)}
                                    </dt>
                                    <dd>
                                        {page.subtotal === null ? (
                                            "—"
                                        ) : (
                                            <Money value={page.subtotal} />
                                        )}
                                    </dd>
                                </div>
                                <div className="flex justify-between gap-2">
                                    <dt className="text-muted-foreground">
                                        {t(`${W}.summary.shipping`)}
                                    </dt>
                                    <dd>
                                        {page.shipping === null ? (
                                            t(`${W}.summary.shipping_later`)
                                        ) : (
                                            <Money value={page.shipping} />
                                        )}
                                    </dd>
                                </div>
                                <div className="flex justify-between gap-2">
                                    <dt className="text-muted-foreground">
                                        {t(`${W}.summary.vat`)}
                                    </dt>
                                    <dd>
                                        {page.vat === null ? (
                                            "—"
                                        ) : (
                                            <Money value={page.vat} />
                                        )}
                                    </dd>
                                </div>
                                <div className="flex justify-between gap-2 text-label-16">
                                    <dt>{t(`${W}.summary.total`)}</dt>
                                    <dd data-test="place-total">
                                        <Money value={page.total} />
                                    </dd>
                                </div>
                            </dl>
                        )}
                        <p className="text-copy-13 text-muted-foreground">
                            {t(`${W}.summary.no_discounts`)}
                        </p>

                        {mayPlace ? (
                            <div className="grid gap-3">
                                {passable.map((blocker) => {
                                    const key = tickOf(blocker.code);
                                    const missing = pressed && !form.data[key];

                                    return (
                                        <div
                                            key={blocker.code}
                                            className="grid gap-1"
                                        >
                                            <Field
                                                orientation="horizontal"
                                                data-invalid={
                                                    missing ? true : undefined
                                                }
                                            >
                                                <Checkbox
                                                    id={key}
                                                    checked={form.data[key]}
                                                    onCheckedChange={(on) =>
                                                        form.setData(
                                                            key,
                                                            on === true,
                                                        )
                                                    }
                                                    aria-invalid={
                                                        missing
                                                            ? true
                                                            : undefined
                                                    }
                                                    data-test={`place-pass-${blocker.code}`}
                                                />
                                                <FieldLabel
                                                    htmlFor={key}
                                                    className="text-copy-14 font-medium text-foreground"
                                                >
                                                    {t(
                                                        `${W}.blockers.${blocker.code}`,
                                                    )}
                                                </FieldLabel>
                                            </Field>
                                            {missing ? (
                                                <FieldError>
                                                    {t(`${W}.blockers.needed`)}
                                                </FieldError>
                                            ) : null}
                                        </div>
                                    );
                                })}
                                <div className="grid gap-1">
                                    <Field
                                        orientation="horizontal"
                                        data-invalid={
                                            pressed && !form.data.terms_by_phone
                                                ? true
                                                : undefined
                                        }
                                    >
                                        <Checkbox
                                            id="terms_by_phone"
                                            checked={form.data.terms_by_phone}
                                            onCheckedChange={(on) =>
                                                form.setData(
                                                    "terms_by_phone",
                                                    on === true,
                                                )
                                            }
                                            aria-invalid={
                                                pressed &&
                                                !form.data.terms_by_phone
                                                    ? true
                                                    : undefined
                                            }
                                            data-test="place-terms"
                                        />
                                        <FieldLabel
                                            htmlFor="terms_by_phone"
                                            className="text-copy-14 font-medium text-foreground"
                                        >
                                            {t(`${W}.terms.tick`)}
                                        </FieldLabel>
                                    </Field>
                                    {page.terms === null ? null : (
                                        <a
                                            href={page.terms.url}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="w-fit text-copy-13 underline underline-offset-4"
                                        >
                                            {t(`${W}.terms.read`)}
                                        </a>
                                    )}
                                    {pressed && !form.data.terms_by_phone ? (
                                        <FieldError>
                                            {t(`${W}.terms.needed`)}
                                        </FieldError>
                                    ) : null}
                                </div>
                                <TextareaField
                                    id="note"
                                    label={t(`${W}.note.label`)}
                                    helper={t(`${W}.note.helper`)}
                                    check={checks.box("note", form.errors.note)}
                                    value={form.data.note}
                                    onChange={(event) =>
                                        form.setData("note", event.target.value)
                                    }
                                    maxLength={NOTE_MOST}
                                    rows={3}
                                    data-test="place-note"
                                />
                                <ActionButton
                                    loading={form.processing || choosing}
                                    onClick={place}
                                    data-test="place-order"
                                >
                                    {t(`${W}.place`)}
                                </ActionButton>
                            </div>
                        ) : page.quoteId !== null && page.terms === null ? (
                            <Note
                                variant="error"
                                data-test="place-terms-missing"
                            >
                                {t(`${W}.terms.missing`)}
                            </Note>
                        ) : null}
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    );
}
