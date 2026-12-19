import { Link } from '@inertiajs/react';
import Logo from '../../Components/Logo';
import Seo from '../../Components/Seo';

function formatMoney(value) {
    return new Intl.NumberFormat('en-GH', {
        style: 'currency',
        currency: 'GHS',
    }).format(Number(value));
}

function summaryValue(row) {
    if (row.amount !== null && row.amount !== undefined) {
        return formatMoney(row.amount);
    }

    return row.text;
}

export default function Receipt({ order }) {
    return (
        <div className="min-h-screen bg-[#eef1f6] px-4 py-10 text-ink print:bg-white print:p-0">
            <Seo />
            <style>
                {`@media print {
                    body { background: #fff !important; }
                    #wellth-boot-loader { display: none !important; }
                }`}
            </style>

            <article className="mx-auto w-full max-w-[420px] overflow-hidden rounded-xl bg-white shadow-[0_18px_50px_-28px_rgba(15,23,42,0.55)] print:max-w-none print:rounded-none print:shadow-none">
                <div className="h-1.5 bg-gradient-to-r from-forest to-punch" />

                <header className="px-6 pt-7 text-center">
                    <Logo className="mx-auto h-24 w-auto" />
                    <h1 className="mt-2 font-display text-[1.35rem] font-extrabold tracking-wide text-forest uppercase">
                        {order.shop.name}
                    </h1>
                    <p className="mt-2 text-[11px] leading-relaxed font-semibold tracking-wide text-ink/70 uppercase">
                        {order.shop.line}
                    </p>
                    <p className="text-[11px] font-semibold tracking-wide text-ink/70">{order.shop.phone}</p>
                    <p className="mt-4 text-[11px] font-bold tracking-[0.22em] text-punch uppercase">Official receipt</p>
                </header>

                <div className="mt-4 flex items-start justify-between gap-4 border-t border-dashed border-black/15 px-6 py-4 text-[12px]">
                    <div className="min-w-0">
                        <p>
                            Customer: <span className="font-bold uppercase">{order.customer_name}</span>
                        </p>
                        <p className="mt-1">
                            Receipt No: <span className="font-bold">{order.uuid}</span>
                        </p>
                    </div>
                    <p className="shrink-0 text-right text-ink/75">{order.issued_at}</p>
                </div>

                <div className="border-t border-dashed border-black/15 px-6 py-3">
                    <div className="grid grid-cols-[1fr_4.5rem_5.5rem] gap-x-3 text-[10px] font-bold tracking-[0.16em] text-ink/45 uppercase">
                        <span>Item</span>
                        <span className="text-right">Qty</span>
                        <span className="text-right">Total</span>
                    </div>

                    <ul className="mt-2 space-y-3">
                        {order.items.map((item) => (
                            <li
                                key={`${item.product_name}-${item.quantity}-${item.line_total}`}
                                className="grid grid-cols-[1fr_4.5rem_5.5rem] gap-x-3 text-[13px]"
                            >
                                <div className="min-w-0">
                                    <p className="font-semibold tracking-wide uppercase">{item.product_name}</p>
                                    <p className="text-[11px] text-ink/55">{formatMoney(item.unit_price)} each</p>
                                    {item.option_label && (
                                        <p className="text-[11px] text-ink/55">{item.option_label}</p>
                                    )}
                                    {item.pack_label && (
                                        <p className="text-[11px] leading-snug text-ink/55">{item.pack_label}</p>
                                    )}
                                </div>
                                <p className="text-right">{item.quantity}</p>
                                <p className="text-right font-medium">{formatMoney(item.line_total)}</p>
                            </li>
                        ))}
                    </ul>
                </div>

                <dl className="space-y-1.5 border-t border-dashed border-black/15 px-6 py-4 text-[13px]">
                    {order.summary.map((row) => (
                        <div
                            key={row.label}
                            className={
                                row.emphasis
                                    ? 'flex items-baseline justify-between gap-4 pt-1 text-base font-extrabold text-forest'
                                    : 'flex items-baseline justify-between gap-4'
                            }
                        >
                            <dt>{row.label}</dt>
                            <dd className="text-right">{summaryValue(row)}</dd>
                        </div>
                    ))}
                </dl>

                <footer className="border-t border-dashed border-black/15 px-6 py-5 text-center text-[10px] leading-relaxed font-semibold tracking-[0.14em] text-ink/55 uppercase">
                    <p>Thank you for choosing {order.shop.name}</p>
                    <p>Made fresh to order</p>
                </footer>
            </article>

            <div className="mx-auto mt-6 flex w-full max-w-[420px] flex-col items-center gap-3 print:hidden">
                <button
                    type="button"
                    onClick={() => window.print()}
                    className="cursor-pointer rounded-full bg-forest px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-leaf-800"
                >
                    Save / Print
                </button>
                <Link href={`/checkout/confirmation/${order.uuid}`} className="text-sm font-semibold text-ink/60 hover:text-ink">
                    Back to order
                </Link>
            </div>
        </div>
    );
}
