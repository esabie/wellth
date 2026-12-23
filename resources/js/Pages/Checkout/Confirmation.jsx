import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import PaymentProofReceivedModal from '../../Components/PaymentProofReceivedModal';
import ShopLayout from '../../Layouts/ShopLayout';

function formatMoney(value) {
    return new Intl.NumberFormat('en-GH', {
        style: 'currency',
        currency: 'GHS',
    }).format(Number(value));
}

function confirmationCopy(order) {
    if (order.status === 'awaiting_confirmation') {
        return {
            heading: 'Screenshot received.',
            body: `Thanks, ${order.customer_name}. We're reviewing your MoMo payment proof and will text ${order.customer_phone} once it's confirmed. Please allow up to one week after confirmation for preparation and delivery.`,
        };
    }

    if (order.status === 'preparing') {
        return {
            heading: "We're preparing your shots.",
            body: `Your order is in the kitchen, ${order.customer_name}. We'll text you once it has been delivered.`,
        };
    }

    if (order.status === 'shipped') {
        return {
            heading: 'Your order is on the way.',
            body: `Your shots have left our kitchen, ${order.customer_name}. They're headed to ${order.shipping_city}. We'll text you when they arrive.`,
        };
    }

    if (order.status === 'delivered') {
        return {
            heading: 'Your order has arrived.',
            body: `Your shots have been delivered, ${order.customer_name}. Enjoy the ritual.`,
        };
    }

    return {
        heading: 'Order confirmed.',
        body: `We've confirmed your payment, ${order.customer_name}. A confirmation text is on the way. Shots are made fresh — please allow up to one week for delivery.`,
    };
}

export default function Confirmation({ order }) {
    const { flash } = usePage().props;
    const copy = confirmationCopy(order);
    const [proofModalOpen, setProofModalOpen] = useState(() => Boolean(flash?.payment_proof_received));

    return (
        <ShopLayout>
            <PaymentProofReceivedModal
                open={proofModalOpen}
                phone={order.customer_phone}
                onClose={() => setProofModalOpen(false)}
            />

            <section className="mx-auto max-w-3xl px-4 py-12 sm:px-6 sm:py-16">
                <p className="text-xs font-bold tracking-[0.18em] text-forest/50 uppercase">Thank you</p>
                <h1 className="mt-3 font-display text-4xl font-extrabold tracking-tight text-ink sm:text-5xl">
                    {copy.heading}
                </h1>
                <p className="mt-3 max-w-xl text-ink/65">{copy.body}</p>

                <div className="mt-10 rounded-[1.5rem] bg-white p-6 ring-1 ring-black/5 sm:p-8">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p className="text-xs font-bold tracking-wide text-ink/45 uppercase">Order number</p>
                            <p className="mt-1 font-mono text-base font-semibold tracking-wide break-all text-ink">
                                {order.uuid}
                            </p>
                            {order.payment_reference && order.payment_reference !== order.uuid && (
                                <p className="mt-2 text-xs text-ink/50">
                                    Payment reference:{' '}
                                    <span className="font-mono font-semibold break-all text-ink">
                                        {order.payment_reference}
                                    </span>
                                </p>
                            )}
                        </div>
                        <p className="font-display text-2xl font-extrabold text-ink">{formatMoney(order.total)}</p>
                    </div>

                    <ul className="mt-6 divide-y divide-black/5 border-t border-black/5">
                        {order.items.map((item) => (
                            <li key={`${item.product_name}-${item.quantity}`} className="flex justify-between gap-4 py-3">
                                <div>
                                    <p className="font-semibold text-ink">{item.product_name}</p>
                                    {item.option_label && (
                                        <p className="mt-1 text-xs font-semibold text-forest">{item.option_label}</p>
                                    )}
                                    {item.pack_label && (
                                        <p className="mt-1 text-xs leading-snug text-forest">{item.pack_label}</p>
                                    )}
                                    <p className="text-xs text-ink/50">Qty {item.quantity}</p>
                                </div>
                                <p className="text-sm font-bold text-ink">{formatMoney(item.line_total)}</p>
                            </li>
                        ))}
                    </ul>

                    {Number(order.service_fee_amount) > 0 && (
                        <div className="mt-4 flex justify-between border-t border-black/5 pt-4 text-sm text-ink/65">
                            <span>Service fee</span>
                            <span className="font-semibold text-ink">{formatMoney(order.service_fee_amount)}</span>
                        </div>
                    )}

                    <div className="mt-6 border-t border-black/5 pt-5 text-sm text-ink/70">
                        <p className="font-semibold text-ink">Delivering to</p>
                        <p className="mt-1">{order.shipping_line1}</p>
                        {order.shipping_line2 && <p>{order.shipping_line2}</p>}
                        <p>
                            {order.shipping_city}
                            {order.shipping_region ? `, ${order.shipping_region}` : ''}
                        </p>
                    </div>
                </div>

                <div className="mt-8 flex flex-wrap gap-3">
                    <Link
                        href={`/checkout/confirmation/${order.uuid}/receipt`}
                        className="inline-flex cursor-pointer rounded-full bg-ink px-6 py-3 text-sm font-bold text-white transition hover:bg-leaf-800"
                    >
                        View receipt
                    </Link>
                    <Link
                        href="/shop"
                        className="inline-flex cursor-pointer rounded-full px-6 py-3 text-sm font-bold text-ink ring-1 ring-black/10 transition hover:bg-white"
                    >
                        Back to shop
                    </Link>
                </div>
            </section>
        </ShopLayout>
    );
}
