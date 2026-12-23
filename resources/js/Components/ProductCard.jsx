import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { productRequiresGingerChoice, useGingerChoice } from './GingerChoiceModal';
import { productRequiresLactoseChoice, useLactoseChoice } from './LactoseChoiceModal';
import ProductTags, { isComingSoon } from './ProductTags';
import { cartMutationOptions } from '../lib/cartVisit';

function formatMoney(value) {
    return new Intl.NumberFormat('en-GH', {
        style: 'currency',
        currency: 'GHS',
    }).format(Number(value));
}

export default function ProductCard({ product }) {
    const [adding, setAdding] = useState(false);

    const comingSoon = isComingSoon(product.tags);
    const needsLactose = productRequiresLactoseChoice(product.slug);
    const needsGinger = productRequiresGingerChoice(product.slug);

    const postToCart = ({ lactoseIntolerant, withGinger } = {}) => {
        if (!product.id || adding || comingSoon) {
            return;
        }

        setAdding(true);
        router.post(
            '/cart',
            {
                product_id: product.id,
                quantity: 1,
                ...(lactoseIntolerant === null || lactoseIntolerant === undefined
                    ? {}
                    : { lactose_intolerant: lactoseIntolerant }),
                ...(withGinger === null || withGinger === undefined ? {} : { with_ginger: withGinger }),
            },
            {
                ...cartMutationOptions,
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

    const addToCart = (event) => {
        event.preventDefault();
        event.stopPropagation();

        if (comingSoon) {
            return;
        }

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

    return (
        <article className="group flex h-full flex-col overflow-hidden rounded-xl bg-white shadow-[0_10px_40px_-12px_rgba(31,61,42,0.22)] ring-1 ring-black/[0.04] transition duration-300 hover:-translate-y-1 hover:shadow-[0_22px_50px_-14px_rgba(31,61,42,0.3)] sm:rounded-2xl">
            <Link href={`/shop/${product.slug}`} className="flex min-h-0 flex-1 flex-col">
                <div className="relative aspect-square overflow-hidden bg-[#ebe6dc]">
                    {product.image ? (
                        <img
                            src={product.image}
                            alt={product.name}
                            className={`h-full w-full object-cover object-center transition duration-700 ease-out group-hover:scale-105 ${comingSoon ? 'grayscale' : ''}`}
                            loading="lazy"
                        />
                    ) : (
                        <div className="flex h-full items-center justify-center px-2 text-center font-display text-sm text-forest/30 sm:text-lg">
                            {product.name}
                        </div>
                    )}
                    <ProductTags tags={product.tags} className="absolute top-3 left-3 z-10" />
                    <div className="pointer-events-none absolute inset-x-0 bottom-0 h-12 bg-gradient-to-t from-black/10 to-transparent sm:h-16" />
                </div>

                <div className="flex flex-1 flex-col px-3 pt-3 sm:px-5 sm:pt-4">
                    <div className="flex flex-col gap-0.5 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
                        <h3 className="line-clamp-2 font-display text-[0.95rem] leading-tight font-bold tracking-tight text-forest sm:text-lg">
                            {product.name}
                        </h3>
                        {product.bottle_size && (
                            <span className="shrink-0 text-[10px] font-semibold tracking-[0.12em] text-forest/40 uppercase sm:text-[11px]">
                                {product.bottle_size}
                            </span>
                        )}
                    </div>
                    <p className="mt-1.5 text-sm font-semibold tracking-tight text-ink sm:mt-2 sm:text-base">
                        {product.price_from ? `From ${formatMoney(product.price)}` : formatMoney(product.price)}
                    </p>
                    {product.short_description && (
                        <p className="mt-1.5 hidden line-clamp-2 text-sm leading-relaxed text-forest/60 sm:mt-2 sm:block">
                            {product.short_description}
                        </p>
                    )}
                </div>
            </Link>

            <div className="mt-auto px-3 pt-3 pb-3 sm:px-5 sm:pt-4 sm:pb-5">
                {product.view_product ? (
                    <Link
                        href={`/shop/${product.slug}`}
                        className="flex min-h-10 w-full cursor-pointer items-center justify-center gap-1.5 rounded-full bg-ink px-2.5 py-2.5 text-xs font-bold text-white shadow-[0_8px_20px_-10px_rgba(31,61,42,0.55)] transition hover:bg-leaf-800 sm:min-h-11 sm:gap-2 sm:px-4 sm:py-3 sm:text-sm"
                    >
                        <svg
                            aria-hidden="true"
                            viewBox="0 0 24 24"
                            className={`h-3.5 w-3.5 sm:h-4 sm:w-4 ${product.slug === 'fruit-basket' ? 'hidden sm:block' : ''}`}
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.8"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z" />
                            <circle cx="12" cy="12" r="2.5" />
                        </svg>
                        <span className={product.slug === 'fruit-basket' ? 'whitespace-nowrap' : undefined}>
                            {product.slug === 'fruit-basket' ? 'View Basket Options' : 'View product'}
                        </span>
                    </Link>
                ) : (
                    <button
                        type="button"
                        onClick={addToCart}
                        disabled={adding || comingSoon}
                        className="flex min-h-10 w-full cursor-pointer items-center justify-center gap-1.5 rounded-full bg-ink px-2.5 py-2.5 text-xs font-bold text-white shadow-[0_8px_20px_-10px_rgba(31,61,42,0.55)] transition hover:bg-leaf-800 disabled:cursor-not-allowed disabled:opacity-60 sm:min-h-11 sm:gap-2 sm:px-4 sm:py-3 sm:text-sm"
                    >
                        <svg
                            aria-hidden="true"
                            viewBox="0 0 24 24"
                            className="h-3.5 w-3.5 sm:h-4 sm:w-4"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.8"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <path d="M6 7h12l-1.2 11.2a2 2 0 0 1-2 1.8H9.2a2 2 0 0 1-2-1.8L6 7Z" />
                            <path d="M9 7V5.8A3 3 0 0 1 12 2.8 3 3 0 0 1 15 5.8V7" />
                        </svg>
                        <span>{comingSoon ? 'Coming soon' : adding ? 'Adding…' : 'Add to Cart'}</span>
                    </button>
                )}
            </div>
            {lactoseModal}
            {gingerModal}
        </article>
    );
}
