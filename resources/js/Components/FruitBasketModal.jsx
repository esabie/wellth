import { useEffect, useId, useRef } from 'react';
import { createPortal } from 'react-dom';

function formatMoney(value) {
    return new Intl.NumberFormat('en-GH', {
        style: 'currency',
        currency: 'GHS',
    }).format(Number(value));
}

export default function FruitBasketModal({ basket, adding, onCancel, onAdd }) {
    const titleId = useId();
    const descriptionId = useId();
    const dialogRef = useRef(null);
    const onCancelRef = useRef(onCancel);
    const canDismissRef = useRef(false);

    useEffect(() => {
        onCancelRef.current = onCancel;
    }, [onCancel]);

    useEffect(() => {
        if (!basket) {
            return undefined;
        }

        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        canDismissRef.current = false;
        dialogRef.current?.focus({ preventScroll: true });

        const dismissTimer = window.setTimeout(() => {
            canDismissRef.current = true;
        }, 350);

        const onKeyDown = (event) => {
            if (event.key === 'Escape' && canDismissRef.current) {
                onCancelRef.current();
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => {
            window.clearTimeout(dismissTimer);
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [basket]);

    if (!basket || typeof document === 'undefined') {
        return null;
    }

    return createPortal(
        <div key={basket.slug} className="fixed inset-0 z-[60] flex h-dvh items-center justify-center p-4">
            <button
                type="button"
                aria-label="Close basket details"
                className="fruit-basket-modal-backdrop absolute inset-0 bg-ink/50 backdrop-blur-[10px]"
                onClick={() => {
                    if (canDismissRef.current) {
                        onCancel();
                    }
                }}
            />

            <div
                ref={dialogRef}
                role="dialog"
                tabIndex={-1}
                aria-modal="true"
                aria-labelledby={titleId}
                aria-describedby={descriptionId}
                className="fruit-basket-modal-panel relative max-h-[90dvh] w-full max-w-md overflow-y-auto rounded-3xl bg-white p-6 shadow-[0_24px_80px_-24px_rgba(26,26,26,0.45)] outline-none sm:p-8"
            >
                <p className="fruit-basket-modal-copy fruit-basket-modal-copy-1 text-[11px] font-bold tracking-[0.16em] text-forest/55 uppercase">
                    Wellth basket
                </p>
                <h2
                    id={titleId}
                    className="fruit-basket-modal-copy fruit-basket-modal-copy-2 mt-2 font-display text-2xl font-semibold tracking-tight text-ink"
                >
                    {basket.name}
                </h2>
                <p className="fruit-basket-modal-copy fruit-basket-modal-copy-3 mt-2 text-lg font-semibold text-ink">
                    {formatMoney(basket.price)}
                </p>
                <p
                    id={descriptionId}
                    className="fruit-basket-modal-copy fruit-basket-modal-copy-4 mt-3 text-sm leading-relaxed text-ink/70"
                >
                    This basket is arranged with the fruits listed below.
                </p>

                <ul className="mt-5 grid grid-cols-2 gap-2">
                    {(basket.ingredients ?? []).map((ingredient, index) => (
                        <li
                            key={ingredient}
                            className="fruit-basket-modal-ingredient rounded-2xl bg-mist px-3 py-2 text-sm font-semibold text-forest"
                            style={{ animationDelay: `${580 + index * 40}ms` }}
                        >
                            {ingredient}
                        </li>
                    ))}
                </ul>

                <p className="fruit-basket-modal-copy mt-4 text-sm leading-relaxed font-bold text-ink" style={{ animationDelay: '900ms' }}>
                    NB: Final arrangements depend on seasonality of fruits
                </p>

                <div className="fruit-basket-modal-actions mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        onClick={onCancel}
                        className="min-h-11 cursor-pointer rounded-full border border-black/10 px-5 py-2.5 text-sm font-bold text-ink outline-none transition hover:bg-mist focus-visible:ring-2 focus-visible:ring-forest/40 focus-visible:ring-offset-2"
                    >
                        Back
                    </button>
                    <button
                        type="button"
                        disabled={adding}
                        onClick={onAdd}
                        className="min-h-11 cursor-pointer rounded-full bg-ink px-5 py-2.5 text-sm font-extrabold text-white outline-none transition hover:bg-leaf-800 focus-visible:ring-2 focus-visible:ring-forest/40 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {adding ? 'Adding…' : 'Add to cart'}
                    </button>
                </div>
            </div>
        </div>,
        document.body,
    );
}
