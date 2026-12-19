import { Link, usePage } from '@inertiajs/react';
import { useCallback, useState } from 'react';
import ChristmasMusic from '../Components/ChristmasMusic';
import HangingChristmasDecor from '../Components/HangingChristmasDecor';
import Logo from '../Components/Logo';
import Seo from '../Components/Seo';
import { shareThankYouCard } from '../lib/thankYouCard';

function Heart() {
    return (
        <svg viewBox="0 0 64 56" className="h-11 w-11 sm:h-12 sm:w-12" fill="none" aria-hidden="true">
            <path
                d="M32 48c0 0-22-14-25.5-25.2C4.2 14.2 9.4 7.2 16.6 8.2c5 .7 8.6 4.2 11.4 9.2.8 1.4 2 3.6 4 3.6s3.2-2.2 4-3.6c2.8-5 6.4-8.5 11.4-9.2 7.2-1 12.4 6 10.1 14.6C54 34 32 48 32 48z"
                stroke="currentColor"
                strokeWidth="2.4"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </svg>
    );
}

export default function ThankYou({ note }) {
    const logoUrl = usePage().props.assets?.logo ?? '/images/logo.png';
    const [shareState, setShareState] = useState('idle');

    const share = useCallback(async () => {
        if (shareState === 'working') {
            return;
        }

        setShareState('working');

        try {
            const result = await shareThankYouCard(note, logoUrl);
            setShareState(result === 'downloaded' ? 'saved' : 'idle');

            if (result === 'downloaded') {
                window.setTimeout(() => setShareState('idle'), 2200);
            }
        } catch {
            setShareState('idle');
        }
    }, [logoUrl, note, shareState]);

    const shareLabel = shareState === 'working' ? 'Sharing' : shareState === 'saved' ? 'Saved' : 'Share';

    return (
        <div className="relative flex min-h-dvh flex-col bg-[#f3ecdf] text-[#3f342c]">
            <Seo />
            <HangingChristmasDecor />
            <button
                type="button"
                onClick={share}
                disabled={shareState === 'working'}
                className="absolute top-[max(0.85rem,env(safe-area-inset-top))] right-5 z-10 text-[0.68rem] font-semibold tracking-[0.2em] text-[#3f342c]/50 uppercase transition hover:text-[#3f342c] disabled:opacity-40"
            >
                {shareLabel}
            </button>

            <div className="flex flex-1 flex-col items-center justify-center px-5 pt-32 pb-6 sm:pt-40">
                <Heart />
                <h1 className="mt-12 text-center font-serif text-[clamp(1.45rem,5.2vw,2.15rem)] font-semibold sm:mt-16">
                    <span className="flex flex-col items-center gap-[0.85em]">
                        {note.lines.map((line, index) => (
                            <span key={index} className="block px-1 leading-none whitespace-nowrap">
                                {line.map((part, partIndex) => (
                                    <span key={partIndex}>
                                        {partIndex > 0 ? ' ' : null}
                                        <span
                                            className={
                                                part.style === 'script'
                                                    ? 'font-script text-[1.48em] leading-none font-normal'
                                                    : undefined
                                            }
                                        >
                                            {part.text}
                                        </span>
                                    </span>
                                ))}
                            </span>
                        ))}
                    </span>
                    <span className="mt-11 block pb-[0.35em] font-script text-[clamp(3.5rem,12.5vw,5.6rem)] leading-none font-normal sm:mt-14">
                        {note.close}
                    </span>
                </h1>
            </div>

            <Link
                href="/"
                aria-label="Wellth"
                className="mx-auto mt-4 mb-[max(1.35rem,env(safe-area-inset-bottom))] block rounded-2xl"
            >
                <Logo className="h-12 w-auto sm:h-14" />
            </Link>
            <p className="mx-auto mb-4 max-w-md px-5 text-center text-[0.65rem] leading-relaxed text-[#3f342c]/40">
                Christmas music is Jingle Bells, performed by Kevin MacLeod at incompetech.com, licensed under Creative Commons Attribution 4.0.
            </p>
            <ChristmasMusic />
        </div>
    );
}
