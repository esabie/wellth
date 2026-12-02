import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { productRequiresGingerChoice, useGingerChoice } from '../../Components/GingerChoiceModal';
import { productRequiresLactoseChoice, useLactoseChoice } from '../../Components/LactoseChoiceModal';
import ProductTags, { isComingSoon } from '../../Components/ProductTags';
import ShopLayout from '../../Layouts/ShopLayout';
import { cartMutationOptions } from '../../lib/cartVisit';

function formatMoney(value) {
    return new Intl.NumberFormat('en-GH', {
        style: 'currency',
        currency: 'GHS',
    }).format(Number(value));
}

function standardPackLine(items) {
    if (!items?.length) {
        return '5 of each shot';
    }

    const names = items.map((item) => item.name);
    const quantity = Number(items[0].quantity);
    const sameQuantity = items.every((item) => Number(item.quantity) === quantity);

    if (!sameQuantity || names.length === 1) {
        return items.map((item) => `${item.name} × ${item.quantity}`).join(', ');
    }

    if (names.length === 2) {
        return `${quantity} each of ${names[0]} and ${names[1]}`;
    }

    return `${quantity} each of ${names.slice(0, -1).join(', ')}, and ${names[names.length - 1]}`;
}

export default function Show({ formula }) {
    const { errors } = usePage().props;
    const [adding, setAdding] = useState(false);
    const [packType, setPackType] = useState(null);
    const [shotQuantities, setShotQuantities] = useState({});
    const needsLactose = productRequiresLactoseChoice(formula.slug);
    const needsGinger = productRequiresGingerChoice(formula.slug);
    const choosesPack = Boolean(formula.chooses_pack);
    const shots = formula.shots ?? [];
    const standardPack = formula.standard_pack ?? [];
    const packSize = Number(formula.pack_units ?? 1);
    const chosenCount = shots.reduce((sum, shot) => sum + (Number(shotQuantities[shot.id]) || 0), 0);
    const packChosen = packType === 'standard' || (packType === 'custom' && chosenCount === packSize);
    const customReady = !choosesPack || packChosen;
    const packError = Array.isArray(errors?.pack) ? errors.pack[0] : errors?.pack;

    const setShotQuantity = (shotId, next) => {
        setShotQuantities((current) => {
            const others = shots.reduce((sum, shot) => {
                if (shot.id === shotId) {
                    return sum;
                }

                return sum + (Number(current[shot.id]) || 0);
            }, 0);
            const capped = Math.max(0, Math.min(next, Math.max(0, packSize - others)));

            return { ...current, [shotId]: capped };
        });
    };

    const postToCart = ({ lactoseIntolerant, withGinger } = {}) => {
        if (!formula.product_id || isComingSoon(formula.tags) || !customReady) {
            return;
        }

        const pack = choosesPack && packType === 'custom'
            ? shots
                .map((shot) => ({
                    product_id: shot.id,
                    quantity: Number(shotQuantities[shot.id]) || 0,
                }))
                .filter((row) => row.quantity > 0)
            : null;

        setAdding(true);
        router.post(
            '/cart',
            {
                product_id: formula.product_id,
                quantity: 1,
                ...(lactoseIntolerant === null || lactoseIntolerant === undefined
                    ? {}
                    : { lactose_intolerant: lactoseIntolerant }),
                ...(withGinger === null || withGinger === undefined ? {} : { with_ginger: withGinger }),
                ...(pack ? { pack } : {}),
            },
            {
                ...cartMutationOptions,
                only: ['cart', 'flash', 'errors'],
                onFinish: () => setAdding(false),
            },
        );
    };

    const { requestChoice: requestLactoseChoice, modal: lactoseModal } = useLactoseChoice((lactoseIntolerant) => {
        postToCart({ lactoseIntolerant });
    });

    const { requestChoice: requestGingerChoice, modal: gingerModal } = useGingerChoice((withGinger) => {
        postToCart({ withGinger });
    });

    const addToCart = () => {
        if (needsLactose) {
            requestLactoseChoice();

            return;
        }

        if (needsGinger) {
            requestGingerChoice();

            return;
        }

        postToCart();
    };

    const comingSoon = isComingSoon(formula.tags);
    const canAdd = Boolean(formula.product_id) && !comingSoon && customReady;
    const addLabel = comingSoon
        ? 'Coming soon'
        : adding
            ? 'Adding…'
            : choosesPack && packType === null
                ? 'Choose a pack'
                : choosesPack && packType === 'custom' && chosenCount !== packSize
                    ? `${chosenCount} of ${packSize}`
                    : 'Add to Cart';
    const packUnits = Number(formula.pack_units ?? 1);
    const isPack = packUnits > 1;

    return (
        <ShopLayout>
            <section className="mx-auto max-w-6xl px-4 pt-4 pb-28 sm:px-6 sm:pb-16 sm:pt-5">
                <Link
                    href="/shop"
                    className="text-sm font-medium text-forest/60 transition hover:text-forest"
                >
                    ← Blends
                </Link>

                <div className="mt-6 grid items-start gap-8 sm:gap-10 lg:grid-cols-12 lg:gap-x-12 lg:gap-y-8">
                    <div className="relative order-1 lg:col-span-6 lg:row-start-1">
                        <img
                            src={formula.image}
                            alt={formula.name}
                            className={`aspect-[4/5] w-full rounded-2xl object-cover sm:aspect-square ${comingSoon ? 'grayscale' : ''}`}
                        />
                        <ProductTags tags={formula.tags} className="absolute top-3 left-3" />
                    </div>

                    <div className="order-2 min-w-0 space-y-7 lg:col-span-6 lg:row-span-2 lg:row-start-1 lg:pt-2">
                        <div>
                            <h1 className="font-serif text-4xl leading-[1.05] font-bold tracking-tight text-forest sm:text-5xl">
                                {formula.name}
                            </h1>

                            <p className="mt-4 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                                <span className="font-display text-2xl font-extrabold tracking-tight text-ink">
                                    {formatMoney(formula.price)}
                                </span>
                                <span className="text-sm text-ink/50">
                                    {isPack
                                        ? formula.bottle_size || `${packUnits} bottles`
                                        : `per bottle${formula.bottle_size ? ` · ${formula.bottle_size}` : ''}`}
                                </span>
                            </p>

                            <div className="mt-7 max-w-xl space-y-3">
                                <p className="text-lg leading-snug font-medium text-forest">
                                    {formula.blurb}
                                </p>
                                <p className="text-[15px] leading-relaxed text-ink/65">
                                    {formula.description}
                                </p>
                            </div>
                        </div>

                        {formula.highlights?.length > 0 && (
                            <div className="border-t border-forest/12 pt-7">
                                <h2 className="font-serif text-xl font-bold text-forest">
                                    Why you&apos;ll love it
                                </h2>
                                <ul className="mt-4 space-y-2.5">
                                    {formula.highlights.map((highlight) => (
                                        <li
                                            key={highlight}
                                            className="flex gap-3 text-[15px] leading-snug text-ink/75"
                                        >
                                            <span
                                                aria-hidden="true"
                                                className="mt-[0.45em] h-1 w-1 shrink-0 rounded-full bg-punch"
                                            />
                                            <span>{highlight}</span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        {(formula.taste || formula.ritual) && (
                            <dl className="grid gap-6 border-t border-forest/12 pt-7 sm:grid-cols-2">
                                {formula.taste && (
                                    <div>
                                        <dt className="text-[11px] font-bold tracking-[0.16em] text-forest/45 uppercase">
                                            Taste
                                        </dt>
                                        <dd className="mt-2 text-[15px] leading-relaxed text-forest/85">
                                            {formula.taste}
                                        </dd>
                                    </div>
                                )}
                                {formula.ritual && (
                                    <div>
                                        <dt className="text-[11px] font-bold tracking-[0.16em] text-forest/45 uppercase">
                                            Daily ritual
                                        </dt>
                                        <dd className="mt-2 text-[15px] leading-relaxed text-forest/85">
                                            {formula.ritual}
                                        </dd>
                                    </div>
                                )}
                            </dl>
                        )}

                        {choosesPack && (
                            <div className="border-t border-forest/12 pt-7">
                                <p className="text-[11px] font-bold tracking-[0.16em] text-forest/45 uppercase">
                                   Select A pack
                                </p>
                                <div className="mt-4 grid gap-3">
                                    <button
                                        type="button"
                                        aria-pressed={packType === 'standard'}
                                        onClick={() => setPackType('standard')}
                                        className={`w-full rounded-2xl px-4 py-3 text-left transition ${
                                            packType === 'standard'
                                                ? 'bg-ink text-white'
                                                : 'bg-white text-forest ring-1 ring-forest/10 hover:ring-forest/25'
                                        }`}
                                    >
                                        <span className="block text-sm font-bold">Standard pack</span>
                                        <span className="mt-1 block text-xs leading-relaxed font-medium opacity-70">
                                            {standardPackLine(standardPack)}
                                        </span>
                                    </button>
                                    <button
                                        type="button"
                                        aria-pressed={packType === 'custom'}
                                        onClick={() => setPackType('custom')}
                                        className={`w-full rounded-2xl px-4 py-3 text-left transition ${
                                            packType === 'custom'
                                                ? 'bg-ink text-white'
                                                : 'bg-white text-forest ring-1 ring-forest/10 hover:ring-forest/25'
                                        }`}
                                    >
                                        <span className="block text-sm font-bold">Custom pack</span>
                                        <span className="mt-1 block text-xs leading-snug font-medium opacity-70">
                                            Choose any {packSize} shots
                                        </span>
                                    </button>
                                </div>

                                {packType === 'custom' && (
                                    <div className="mt-4">
                                        <p className="text-sm font-semibold text-forest">
                                            {chosenCount} of {packSize} bottles
                                        </p>
                                        {shots.length === 0 ? (
                                            <p className="mt-3 text-sm text-ink/60">
                                                No shots are available to customize right now.
                                            </p>
                                        ) : (
                                            <ul className="mt-3 divide-y divide-forest/10 overflow-hidden rounded-2xl border border-forest/12 bg-white">
                                                {shots.map((shot) => {
                                                    const quantity = Number(shotQuantities[shot.id]) || 0;

                                                    return (
                                                        <li key={shot.id} className="flex items-center gap-3 px-3 py-2.5">
                                                            <div className="h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-[#ebe6dc]">
                                                                {shot.image ? (
                                                                    <img
                                                                        src={shot.image}
                                                                        alt=""
                                                                        className="h-full w-full object-cover"
                                                                    />
                                                                ) : null}
                                                            </div>
                                                            <div className="min-w-0 flex-1">
                                                                <p className="truncate text-sm font-bold text-forest">
                                                                    {shot.name}
                                                                </p>
                                                                {shot.short_description && (
                                                                    <p className="truncate text-xs text-ink/50">
                                                                        {shot.short_description}
                                                                    </p>
                                                                )}
                                                            </div>
                                                            <div className="flex shrink-0 items-center gap-1">
                                                                <button
                                                                    type="button"
                                                                    onClick={() => setShotQuantity(shot.id, quantity - 1)}
                                                                    disabled={quantity === 0}
                                                                    className="flex h-11 w-11 cursor-pointer items-center justify-center rounded-full border border-forest/15 text-base font-bold text-forest transition hover:bg-mist disabled:cursor-not-allowed disabled:opacity-40"
                                                                    aria-label={`Remove one ${shot.name}`}
                                                                >
                                                                    −
                                                                </button>
                                                                <span className="w-6 text-center text-sm font-bold text-forest">
                                                                    {quantity}
                                                                </span>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => setShotQuantity(shot.id, quantity + 1)}
                                                                    disabled={chosenCount >= packSize}
                                                                    className="flex h-11 w-11 cursor-pointer items-center justify-center rounded-full border border-forest/15 text-base font-bold text-forest transition hover:bg-mist disabled:cursor-not-allowed disabled:opacity-40"
                                                                    aria-label={`Add one ${shot.name}`}
                                                                >
                                                                    +
                                                                </button>
                                                            </div>
                                                        </li>
                                                    );
                                                })}
                                            </ul>
                                        )}
                                    </div>
                                )}

                                {packError && (
                                    <p className="mt-3 text-sm font-semibold text-punch">{packError}</p>
                                )}
                            </div>
                        )}

                        <div className="hidden border-t border-forest/12 pt-7 lg:block">
                            <button
                                type="button"
                                onClick={addToCart}
                                disabled={adding || !canAdd}
                                className="flex w-full cursor-pointer items-center justify-center gap-2.5 rounded-2xl bg-ink px-6 py-3.5 text-sm font-semibold text-white shadow-[0_10px_24px_-12px_rgba(31,61,42,0.55)] transition hover:bg-leaf-800 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <svg
                                    aria-hidden="true"
                                    viewBox="0 0 24 24"
                                    className="h-[18px] w-[18px]"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <path d="M6 7h12l-1.2 11.2a2 2 0 0 1-2 1.8H9.2a2 2 0 0 1-2-1.8L6 7Z" />
                                    <path d="M9 7V5.8A3 3 0 0 1 12 2.8 3 3 0 0 1 15 5.8V7" />
                                </svg>
                                <span>{addLabel}</span>
                            </button>

                            <p className="mt-4 max-w-md text-sm leading-relaxed text-ink/55">
                                Made fresh to order. Allow up to one week. Minimum 10 bottles, mix formulas freely.
                                Shipping will be communicated when your order is about to be dispatched.
                            </p>
                        </div>

                        <p className="border-t border-forest/12 pt-7 text-sm leading-relaxed text-ink/55 lg:hidden">
                            Made fresh to order. Allow up to one week. Minimum 10 bottles, mix formulas freely.
                            Shipping will be communicated when your order is about to be dispatched.
                        </p>
                    </div>

                    {formula.ingredients?.length > 0 && (
                        <div className="order-3 lg:col-span-6 lg:row-start-2">
                            <p className="text-[11px] font-bold tracking-[0.18em] text-forest/45 uppercase">
                                What&apos;s inside
                            </p>
                            <div className="mt-4 grid grid-cols-2 gap-x-4 gap-y-5 sm:grid-cols-4">
                                {formula.ingredients.map((ingredient) => (
                                    <figure key={ingredient.name}>
                                        <div className="aspect-square overflow-hidden rounded-xl bg-[#ebe6dc]">
                                            {ingredient.image ? (
                                                <img
                                                    src={ingredient.image}
                                                    alt={ingredient.name}
                                                    className="h-full w-full object-cover"
                                                />
                                            ) : (
                                                <div className="flex h-full items-center justify-center px-2 text-center text-xs font-medium text-ink/40">
                                                    {ingredient.name}
                                                </div>
                                            )}
                                        </div>
                                        <figcaption className="mt-2 text-center text-xs font-medium text-forest/80">
                                            {ingredient.name}
                                        </figcaption>
                                    </figure>
                                ))}
                            </div>
                        </div>
                    )}
                </div>
            </section>

            <div className="fixed inset-x-0 bottom-0 z-40 border-t border-black/5 bg-mist/95 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] backdrop-blur-md lg:hidden">
                <div className="mx-auto flex max-w-6xl items-center gap-3">
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-semibold text-ink">{formula.name}</p>
                        <p className="text-sm font-bold text-ink">{formatMoney(formula.price)}</p>
                    </div>
                    <button
                        type="button"
                        onClick={addToCart}
                        disabled={adding || !canAdd}
                        className="min-h-12 shrink-0 cursor-pointer rounded-full bg-ink px-5 py-3 text-sm font-bold text-white transition hover:bg-leaf-800 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {addLabel}
                    </button>
                </div>
            </div>
            {lactoseModal}
            {gingerModal}
        </ShopLayout>
    );
}
