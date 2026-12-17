import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { useTranslator } from '@/lib/t';

/*
| What staff may do beside a customer's cart (changes-2026-12.md §4.2, owner 2026-12-17): open the customer, write
| to them, call or WhatsApp their phone - and, on the customer's page, place an order for them from it (§4.3). Links only -
| none of them changes the cart. Message is offered only to a
| holder of `ops.message.send_one` in the store (the page says so: `mayMessage`) and opens Ops's composer with the
| customer chosen; Call and WhatsApp need the phone (E.164), which the server leaves out for a customer the reader
| may not see the details of.
*/

export const CART_WORDS = 'sales::admin_carts';

type Props = {
    customerId: string;
    storeCode: string;
    phone: string | null;
    mayMessage: boolean;
    /** The customer's own page; the list offers it, the customer's page itself does not. */
    mayOpen?: boolean;
    /** "Place an order" from this cart (changes-2026-12.md §4.3): `sales.order.place_for_customer` in the store. */
    mayPlace?: boolean;
    test: string;
};

export function CartActions({ customerId, storeCode, phone, mayMessage, mayOpen = false, mayPlace = false, test }: Props) {
    const t = useTranslator();
    const digits = phone === null ? '' : phone.replace(/\D/gu, '');

    return (
        <div className="flex flex-wrap items-center gap-2" data-test={`${test}-actions`}>
            {mayPlace ? (
                <Button asChild size="sm">
                    <Link href={`/admin/customers/${customerId}/place-order?store=${encodeURIComponent(storeCode)}`} data-test={`${test}-place`}>
                        {t(`${CART_WORDS}.actions.place`)}
                    </Link>
                </Button>
            ) : null}
            {mayOpen ? (
                <Button asChild size="sm" variant="outline">
                    <Link href={`/admin/customers/${customerId}`} data-test={`${test}-open`}>
                        {t(`${CART_WORDS}.actions.open`)}
                    </Link>
                </Button>
            ) : null}
            {mayMessage ? (
                <Button asChild size="sm" variant="outline">
                    <Link href={`/admin/messages/new?store=${encodeURIComponent(storeCode)}&customer=${encodeURIComponent(customerId)}`} data-test={`${test}-message`}>
                        {t(`${CART_WORDS}.actions.message`)}
                    </Link>
                </Button>
            ) : null}
            {phone === null ? null : (
                <>
                    <Button asChild size="sm" variant="outline">
                        <a href={`tel:${phone}`} data-test={`${test}-call`}>
                            {t(`${CART_WORDS}.actions.call`)}
                        </a>
                    </Button>
                    <Button asChild size="sm" variant="outline">
                        <a href={`https://wa.me/${digits}`} target="_blank" rel="noopener noreferrer" data-test={`${test}-whatsapp`}>
                            {t(`${CART_WORDS}.actions.whatsapp`)}
                        </a>
                    </Button>
                </>
            )}
        </div>
    );
}
