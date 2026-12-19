import { usePage } from '@inertiajs/react';
import { Money } from '@/components/Money';
import { StoreOffBadge } from '@/components/StoreOffBadge';
import { Time } from '@/components/Time';
import { CART_WORDS as W, CartActions } from '@/components/sales/cart-actions';
import { figure } from '@/lib/digits';
import { useTranslator } from '@/lib/t';
import type { CartsCustomerSectionData } from '@/types/generated/Modules/Sales/Presentation/Http/Resource';
import type { SharedProps } from '@/types/page';

/*
| A customer's cart on the staff customer page (changes-2026-12.md §4.2; access.md amendment 72(a)): one block per
| store the reader holds `sales.cart.view` in - the lines at today's prices, their value, the last change - and the
| ways to reach the customer. Read only. Sales sent nothing for a reader without the job: the section is not drawn.
*/

export function Section({ data }: { data: Record<string, unknown> }) {
    const t = useTranslator();
    const { locale } = usePage<SharedProps>().props;
    // Sales's own shape (CartsCustomerSection): Access hands it over as it came.
    const section = data as unknown as CartsCustomerSectionData;

    return (
        <section className="grid gap-3" data-test="carts-section">
            <h2 className="text-heading-16 text-foreground">{t(`${W}.section.title`)}</h2>

            {section.stores.length === 0 ? (
                <p className="text-copy-14 text-muted-foreground" data-test="carts-none">
                    {t(`${W}.section.none`)}
                </p>
            ) : (
                section.stores.map((store) => (
                    <div key={store.storeCode} className="bg-card rounded-xl shadow-border grid gap-3 p-4" data-test={`carts-store-${store.storeCode}`}>
                        <h3 className="inline-flex items-center gap-1.5 text-label-14 text-foreground">
                            {store.storeName}
                            {store.storeOpen ? null : <StoreOffBadge />}
                        </h3>
                        <ul className="grid gap-2">
                            {store.lines.map((line) => (
                                <li key={`${line.variantId}-${line.mode}`} className="flex flex-wrap items-baseline justify-between gap-2" data-test="carts-line">
                                    <span className="grid gap-0.5">
                                        <span className="text-copy-14 text-foreground">{line.name}</span>
                                        <span className="text-copy-13 text-muted-foreground">
                                            <bdi dir="ltr">{line.code}</bdi> · {t(`${W}.mode.${line.mode}`)} · {t(`${W}.section.quantity`)}: <bdi dir="ltr">{figure(locale, line.quantity)}</bdi>
                                        </span>
                                    </span>
                                    <span className="text-copy-14 text-foreground">{line.total === null ? <span className="text-muted-foreground">{t(`${W}.section.unpriced`)}</span> : <Money value={line.total} />}</span>
                                </li>
                            ))}
                        </ul>
                        <p className="flex flex-wrap items-baseline justify-between gap-2 text-copy-13 text-muted-foreground">
                            <span>
                                {t(`${W}.section.updated`)}: <Time value={store.updatedAt} />
                            </span>
                            <span className="text-label-14 text-foreground">
                                {t(`${W}.section.value`)}: {store.value === null ? '—' : <Money value={store.value} />}
                            </span>
                        </p>
                        <CartActions customerId={section.customerId} storeCode={store.storeCode} phone={store.phone} mayMessage={store.mayMessage} mayPlace={store.mayPlace} test={`carts-${store.storeCode}`} />
                    </div>
                ))
            )}
        </section>
    );
}
