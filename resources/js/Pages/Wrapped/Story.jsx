import { Link, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import Logo from '../../Components/Logo';
import Seo from '../../Components/Seo';
import { shareWrappedCard } from '../../lib/wrappedShare';

const MUSIC_SRC = '/audio/wrapped.mp3?v=2';
const MUSIC_PREF_KEY = 'wrapped-music';

function wantsMusic() {
    try {
        return sessionStorage.getItem(MUSIC_PREF_KEY) !== 'off';
    } catch {
        return true;
    }
}

function rememberMusic(on) {
    try {
        sessionStorage.setItem(MUSIC_PREF_KEY, on ? 'on' : 'off');
    } catch {
        // Private browsing can block storage. The button still works for this visit.
    }
}

function ShareIcon() {
    return (
        <svg viewBox="0 0 24 24" aria-hidden="true" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
            <path d="M12 4v10" />
            <path d="M8.5 7.5 12 4l3.5 3.5" />
            <path d="M6 12.5V18a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2v-5.5" />
        </svg>
    );
}

function SpeakerIcon({ off }) {
    return (
        <svg viewBox="0 0 24 24" aria-hidden="true" className="h-4 w-4" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
            <path d="M4.5 10v4h3l4 3V7l-4 3h-3z" />
            {off ? (
                <path d="M16 10l4 4M20 10l-4 4" />
            ) : (
                <>
                    <path d="M16 9.2a3.6 3.6 0 0 1 0 5.6" />
                    <path d="M18.4 7a6.6 6.6 0 0 1 0 10" />
                </>
            )}
        </svg>
    );
}

const TONES = {
    forest: {
        page: 'bg-[#10261a] text-[#f6f1e7]',
        wash: 'bg-[radial-gradient(circle_at_15%_20%,#3f8f5a_0%,transparent_42%),radial-gradient(circle_at_100%_80%,#e85d2a_0%,transparent_36%)]',
        muted: 'text-[#f6f1e7]/75',
        button: 'bg-[#f6f1e7] text-[#10261a]',
        track: 'bg-white/25',
        fill: 'bg-white',
        logo: 'dark',
    },
    punch: {
        page: 'bg-[#e85d2a] text-white',
        wash: 'bg-[radial-gradient(circle_at_80%_0%,#ffd7a8_0%,transparent_40%),radial-gradient(circle_at_0%_100%,#9a3412_0%,transparent_46%)]',
        muted: 'text-white/80',
        button: 'bg-white text-[#9a3412]',
        track: 'bg-white/30',
        fill: 'bg-white',
        logo: 'dark',
    },
    ink: {
        page: 'bg-[#141414] text-[#f6f1e7]',
        wash: 'bg-[radial-gradient(circle_at_70%_15%,#607850_0%,transparent_36%),radial-gradient(circle_at_0%_90%,#e85d2a_0%,transparent_32%)]',
        muted: 'text-[#f6f1e7]/70',
        button: 'bg-[#f6f1e7] text-[#141414]',
        track: 'bg-white/25',
        fill: 'bg-white',
        logo: 'dark',
    },
    cream: {
        page: 'bg-[#f3eadc] text-[#163024]',
        wash: 'bg-[radial-gradient(circle_at_10%_0%,#ffffff_0%,transparent_40%),radial-gradient(circle_at_100%_100%,#e7c27a_0%,transparent_42%)]',
        muted: 'text-[#163024]/70',
        button: 'bg-[#163024] text-[#f6f1e7]',
        track: 'bg-[#163024]/15',
        fill: 'bg-[#163024]',
        logo: 'light',
    },
    leaf: {
        page: 'bg-[#1d4a32] text-[#f6f1e7]',
        wash: 'bg-[radial-gradient(circle_at_90%_10%,#8fbf73_0%,transparent_38%),radial-gradient(circle_at_0%_100%,#0e2418_0%,transparent_46%)]',
        muted: 'text-[#f6f1e7]/75',
        button: 'bg-[#f6f1e7] text-[#1d4a32]',
        track: 'bg-white/25',
        fill: 'bg-white',
        logo: 'dark',
    },
};

export default function Story({ review }) {
    const logoUrl = usePage().props.assets?.logoDark ?? '/images/logo-dark.png';
    const slides = review.slides ?? [];
    const [index, setIndex] = useState(0);
    const slide = slides[index] ?? slides[0];
    const tone = TONES[slide?.tone] ?? TONES.forest;
    const atStart = index === 0;
    const atEnd = index >= slides.length - 1;

    const clamp = useCallback(
        (target) => Math.min(Math.max(target, 0), slides.length - 1),
        [slides.length],
    );

    const goTo = useCallback(
        (target) => {
            setIndex(clamp(target));
        },
        [clamp],
    );

    const go = useCallback(
        (delta) => {
            setIndex((current) => clamp(current + delta));
        },
        [clamp],
    );

    useEffect(() => {
        const previous = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        return () => {
            document.body.style.overflow = previous;
        };
    }, []);

    useEffect(() => {
        const onKeyDown = (event) => {
            if (event.key === 'ArrowRight' || event.key === ' ') {
                event.preventDefault();
                go(1);
            }

            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                go(-1);
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, [go]);

    const audioRef = useRef(null);
    const wantsSoundRef = useRef(wantsMusic());
    const [musicOn, setMusicOn] = useState(false);
    const [soundChosen, setSoundChosen] = useState(() => wantsMusic());
    const [shareState, setShareState] = useState('idle');

    const playMusic = useCallback(() => {
        const audio = audioRef.current;

        if (!audio || !wantsSoundRef.current) {
            return;
        }

        const pending = audio.play();

        pending.then(() => {
            if (!wantsSoundRef.current) {
                audio.pause();

                return;
            }

            setMusicOn(true);
        }).catch(() => {
            if (wantsSoundRef.current) {
                setMusicOn(false);
            }
        });
    }, []);

    const toggleMusic = useCallback(() => {
        const audio = audioRef.current;

        if (!audio) {
            return;
        }

        if (wantsSoundRef.current) {
            wantsSoundRef.current = false;
            setSoundChosen(false);
            rememberMusic(false);
            audio.pause();
            setMusicOn(false);

            return;
        }

        wantsSoundRef.current = true;
        setSoundChosen(true);
        rememberMusic(true);
        playMusic();
    }, [playMusic]);

    const shareYear = useCallback(async () => {
        if (shareState === 'working') {
            return;
        }

        setShareState('working');

        try {
            const result = await shareWrappedCard(review, logoUrl);
            setShareState(result === 'downloaded' ? 'saved' : 'idle');

            if (result === 'downloaded') {
                window.setTimeout(() => setShareState('idle'), 2200);
            }
        } catch {
            setShareState('idle');
        }
    }, [logoUrl, review, shareState]);

    useEffect(() => {
        const audio = new Audio(MUSIC_SRC);
        audio.loop = true;
        audio.preload = 'auto';
        audio.volume = 0.42;
        audioRef.current = audio;
        playMusic();

        const unlock = (event) => {
            const target = event.target;

            if (target instanceof Element && target.closest('[data-wrapped-music]')) {
                return;
            }

            playMusic();
        };

        window.addEventListener('pointerdown', unlock);
        window.addEventListener('keydown', unlock);

        return () => {
            window.removeEventListener('pointerdown', unlock);
            window.removeEventListener('keydown', unlock);
            audio.pause();
            audioRef.current = null;
        };
    }, [playMusic]);

    if (!slide) {
        return null;
    }

    const favorite = slide.key === 'favorite';
    const rankTitle = slide.key === 'rank' && !/^\d+$/.test(slide.stat ?? 'x');
    const shareLabel = shareState === 'working' ? 'Sharing' : shareState === 'saved' ? 'Saved' : 'Share';

    return (
        <div className={`relative flex min-h-dvh flex-col overflow-hidden ${tone.page}`}>
            <Seo />
            <div aria-hidden="true" className={`pointer-events-none absolute inset-0 ${tone.wash}`} />
            <p
                aria-hidden="true"
                className="pointer-events-none absolute top-[16%] right-[-12vw] z-0 font-display text-[42vw] leading-none font-extrabold tracking-tighter opacity-[0.08] select-none sm:-top-8 sm:right-[-6vw] sm:text-[34vw]"
            >
                {review.year}
            </p>

            <div className="relative z-20 px-4 pt-[max(0.5rem,env(safe-area-inset-top))] sm:px-5">
                <div className="flex gap-1.5" role="tablist" aria-label="Your year">
                    {slides.map((item, itemIndex) => (
                        <button
                            key={item.key}
                            type="button"
                            role="tab"
                            aria-label={`Part ${itemIndex + 1}`}
                            aria-selected={itemIndex === index}
                            onClick={() => goTo(itemIndex)}
                            className="flex h-8 flex-1 items-center"
                        >
                            <span
                                className={`block h-1.5 w-full rounded-full transition ${itemIndex <= index ? tone.fill : tone.track}`}
                            />
                        </button>
                    ))}
                </div>
                <div className="flex items-center justify-between">
                    <Link href="/" aria-label="Wellth">
                        <Logo tone={tone.logo} className="h-10 w-auto sm:h-11" />
                    </Link>
                    <div className="flex items-center gap-3">
                        <button
                            type="button"
                            data-wrapped-share=""
                            onPointerDown={(event) => event.stopPropagation()}
                            onClick={shareYear}
                            disabled={shareState === 'working'}
                            aria-label={shareState === 'saved' ? 'Share card saved' : 'Share your year'}
                            className={`flex h-9 w-9 items-center justify-center rounded-full border border-current/20 disabled:opacity-40 ${tone.muted}`}
                        >
                            <ShareIcon />
                        </button>
                        <button
                            type="button"
                            data-wrapped-music=""
                            onPointerDown={(event) => event.stopPropagation()}
                            onClick={toggleMusic}
                            aria-pressed={musicOn}
                            aria-label={musicOn ? 'Turn music off' : 'Turn music on'}
                            title="Cloud Dancer by Kevin MacLeod"
                            className={`flex h-9 w-9 items-center justify-center rounded-full border border-current/20 ${tone.muted} ${soundChosen && !musicOn ? 'animate-pulse' : ''}`}
                        >
                            <SpeakerIcon off={!musicOn} />
                        </button>
                        <p className={`text-[0.65rem] font-bold tracking-[0.22em] uppercase sm:text-[0.7rem] sm:tracking-[0.32em] ${tone.muted}`}>
                            Wellth {review.year}
                        </p>
                    </div>
                </div>
                <p className="sr-only">
                    Music is Cloud Dancer, performed by Kevin MacLeod at incompetech.com, licensed under Creative Commons Attribution 4.0, https://creativecommons.org/licenses/by/4.0/.
                </p>
            </div>

            <div className="relative z-10 flex min-h-0 flex-1 flex-col">
                <button
                    type="button"
                    aria-label="Previous"
                    disabled={atStart}
                    onClick={() => go(-1)}
                    className="absolute top-0 bottom-28 left-0 z-10 w-1/4 disabled:pointer-events-none"
                />
                <button
                    type="button"
                    aria-label="Next"
                    disabled={atEnd}
                    onClick={() => go(1)}
                    className="absolute top-0 right-0 bottom-28 z-10 w-3/4 disabled:pointer-events-none"
                />

                <div className="flex min-h-0 flex-1 flex-col overflow-y-auto px-5 pt-2 pb-28 sm:px-10 sm:pt-6 sm:pb-32">
                    <article key={slide.key} className="wrapped-rise relative z-20 my-auto max-w-3xl pointer-events-none" aria-live="polite">
                        <p className={`text-xs font-bold tracking-[0.28em] uppercase sm:tracking-[0.34em] ${tone.muted}`}>{slide.kicker}</p>
                        {slide.image && (
                            <img
                                src={slide.image}
                                alt=""
                                className="mt-4 h-32 w-32 -rotate-6 rounded-[1.6rem] object-cover shadow-2xl ring-4 ring-white/50 sm:mt-6 sm:h-56 sm:w-56 sm:rounded-[2rem]"
                            />
                        )}
                        {slide.stat && !favorite && !rankTitle && (
                            <p className="mt-2 font-display text-[20vw] leading-[0.78] font-extrabold tracking-tighter sm:mt-3 sm:text-[9.5rem]">
                                {slide.stat}
                            </p>
                        )}
                        <h1
                            className={`font-display font-extrabold tracking-tight ${
                                favorite || rankTitle
                                    ? 'mt-4 text-5xl leading-[0.88] sm:mt-6 sm:text-8xl'
                                    : 'mt-2 text-[11vw] leading-[0.9] sm:text-7xl'
                            }`}
                        >
                            {slide.title}
                        </h1>
                        {slide.stat && favorite && (
                            <p className="mt-3 font-display text-2xl font-extrabold tracking-tight sm:mt-4 sm:text-4xl">{slide.stat}</p>
                        )}
                        <p className={`mt-4 max-w-xl text-lg leading-snug font-medium sm:mt-5 sm:text-2xl ${tone.muted}`}>{slide.body}</p>
                    </article>
                </div>
            </div>
            <div className="absolute inset-x-0 bottom-0 z-30 flex items-center justify-between px-5 pt-4 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:px-10">
                <button
                    type="button"
                    onClick={() => go(-1)}
                    disabled={atStart}
                    className={`text-sm font-bold tracking-wide uppercase disabled:opacity-30 ${tone.muted}`}
                >
                    Back
                </button>
                {slide.href ? (
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            data-wrapped-share=""
                            onPointerDown={(event) => event.stopPropagation()}
                            onClick={shareYear}
                            disabled={shareState === 'working'}
                            className={`rounded-full border border-current px-5 py-3.5 text-sm font-extrabold tracking-wide uppercase disabled:opacity-40 ${tone.muted}`}
                        >
                            {shareLabel}
                        </button>
                        <Link
                            href={slide.href}
                            className={`pointer-events-auto rounded-full px-6 py-3.5 text-sm font-extrabold tracking-wide uppercase ${tone.button}`}
                        >
                            {slide.href_label}
                        </Link>
                    </div>
                ) : (
                    <button
                        type="button"
                        onClick={() => go(1)}
                        disabled={atEnd}
                        className={`rounded-full px-6 py-3.5 text-sm font-extrabold tracking-wide uppercase disabled:opacity-30 ${tone.button}`}
                    >
                        Next
                    </button>
                )}
            </div>
        </div>
    );
}
