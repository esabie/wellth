import { useCallback, useEffect, useState } from 'react';

const MUSIC_SRC = '/audio/jingle-bells.mp3?v=1';
const MUSIC_PREF_KEY = 'wellth-christmas-music';

let sharedAudio = null;
let mountCount = 0;
let pauseTimer = null;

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

function getAudio() {
    if (!sharedAudio) {
        sharedAudio = new Audio(MUSIC_SRC);
        sharedAudio.loop = true;
        sharedAudio.preload = 'auto';
        sharedAudio.volume = 0.32;
    }

    return sharedAudio;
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

export default function ChristmasMusic() {
    const [musicOn, setMusicOn] = useState(false);
    const [soundWanted, setSoundWanted] = useState(() => wantsMusic());

    const playMusic = useCallback(() => {
        const audio = getAudio();

        if (!wantsMusic()) {
            return;
        }

        const pending = audio.play();

        pending.then(() => {
            if (!wantsMusic()) {
                audio.pause();

                return;
            }

            setMusicOn(true);
        }).catch(() => {
            setMusicOn(false);
        });
    }, []);

    const toggleMusic = useCallback(() => {
        const audio = getAudio();

        if (wantsMusic()) {
            rememberMusic(false);
            setSoundWanted(false);
            audio.pause();
            setMusicOn(false);

            return;
        }

        rememberMusic(true);
        setSoundWanted(true);
        playMusic();
    }, [playMusic]);

    useEffect(() => {
        mountCount += 1;

        if (pauseTimer) {
            window.clearTimeout(pauseTimer);
            pauseTimer = null;
        }

        playMusic();

        const unlock = (event) => {
            const target = event.target;

            if (target instanceof Element && target.closest('[data-christmas-music]')) {
                return;
            }

            playMusic();
        };

        window.addEventListener('pointerdown', unlock);
        window.addEventListener('keydown', unlock);

        return () => {
            window.removeEventListener('pointerdown', unlock);
            window.removeEventListener('keydown', unlock);
            mountCount -= 1;
            pauseTimer = window.setTimeout(() => {
                if (mountCount === 0) {
                    getAudio().pause();
                }
            }, 80);
        };
    }, [playMusic]);

    return (
        <button
            type="button"
            data-christmas-music=""
            onClick={toggleMusic}
            aria-pressed={musicOn}
            aria-label={musicOn ? 'Turn Christmas music off' : 'Turn Christmas music on'}
            title={musicOn ? 'Turn Christmas music off' : 'Turn Christmas music on'}
            className={`fixed bottom-[max(1rem,env(safe-area-inset-bottom))] left-4 z-40 inline-flex min-h-11 min-w-11 items-center justify-center rounded-full border border-ink/10 bg-white/90 text-ink shadow-sm transition hover:border-ink/25 ${
                soundWanted && !musicOn ? 'animate-pulse' : ''
            }`}
        >
            <SpeakerIcon off={!musicOn} />
        </button>
    );
}
