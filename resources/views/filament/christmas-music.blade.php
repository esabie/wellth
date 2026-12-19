<button
    type="button"
    class="hq-christmas-music"
    data-christmas-music
    aria-pressed="false"
    aria-label="Turn Christmas music on"
    title="Turn Christmas music on"
>
    <svg class="hq-christmas-music-icon hq-christmas-music-icon-off" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M4.5 10v4h3l4 3V7l-4 3h-3z" />
        <path d="M16 10l4 4M20 10l-4 4" />
    </svg>
    <svg class="hq-christmas-music-icon hq-christmas-music-icon-on" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M4.5 10v4h3l4 3V7l-4 3h-3z" />
        <path d="M16 9.2a3.6 3.6 0 0 1 0 5.6" />
        <path d="M18.4 7a6.6 6.6 0 0 1 0 10" />
    </svg>
</button>

<p class="hq-christmas-music-credit">
    Christmas music is Jingle Bells, performed by Kevin MacLeod at incompetech.com, licensed under Creative Commons Attribution 4.0, https://creativecommons.org/licenses/by/4.0/.
</p>

<script data-navigate-once>
    (() => {
        if (window.wellthHqChristmasMusic) {
            return;
        }

        window.wellthHqChristmasMusic = true;

        const musicSrc = '/audio/jingle-bells.mp3?v=1';
        const prefKey = 'wellth-christmas-music';
        const audio = new Audio(musicSrc);
        audio.loop = true;
        audio.preload = 'auto';
        audio.volume = 0.32;

        const button = () => document.querySelector('[data-christmas-music]');

        const wantsMusic = () => {
            try {
                return sessionStorage.getItem(prefKey) !== 'off';
            } catch {
                return true;
            }
        };

        const rememberMusic = (on) => {
            try {
                sessionStorage.setItem(prefKey, on ? 'on' : 'off');
            } catch {
                // Private browsing can block storage. The button still works for this visit.
            }
        };

        const syncButton = (playing) => {
            const control = button();

            if (! control) {
                return;
            }

            control.setAttribute('aria-pressed', playing ? 'true' : 'false');
            control.setAttribute('aria-label', playing ? 'Turn Christmas music off' : 'Turn Christmas music on');
            control.setAttribute('title', playing ? 'Turn Christmas music off' : 'Turn Christmas music on');
            control.classList.toggle('is-playing', playing);
            control.classList.toggle('is-waiting', wantsMusic() && ! playing);
        };

        const playMusic = () => {
            if (! wantsMusic()) {
                audio.pause();
                syncButton(false);

                return;
            }

            const pending = audio.play();

            pending.then(() => {
                if (! wantsMusic()) {
                    audio.pause();
                    syncButton(false);

                    return;
                }

                syncButton(true);
            }).catch(() => {
                syncButton(false);
            });
        };

        document.addEventListener('click', (event) => {
            const control = event.target instanceof Element
                ? event.target.closest('[data-christmas-music]')
                : null;

            if (! control) {
                return;
            }

            if (wantsMusic()) {
                rememberMusic(false);
                audio.pause();
                syncButton(false);

                return;
            }

            rememberMusic(true);
            playMusic();
        });

        const unlock = (event) => {
            const target = event.target;

            if (target instanceof Element && target.closest('[data-christmas-music]')) {
                return;
            }

            playMusic();
        };

        window.addEventListener('pointerdown', unlock);
        window.addEventListener('keydown', unlock);
        document.addEventListener('livewire:navigated', playMusic);
        playMusic();
    })();
</script>
