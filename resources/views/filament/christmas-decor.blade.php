@php
    use App\Support\HangingChristmasDecor;

    $wire = HangingChristmasDecor::wirePath();
    $bulbs = HangingChristmasDecor::bulbs();
    $hats = HangingChristmasDecor::hats();
@endphp

<div class="hq-christmas-decor" aria-hidden="true">
    <svg viewBox="0 0 1200 188" preserveAspectRatio="xMidYMin meet">
        <path
            d="{{ $wire }}"
            fill="none"
            stroke="#1c2b20"
            stroke-width="3.2"
            stroke-linecap="round"
            opacity="0.16"
            transform="translate(0 1.5)"
        />
        <path d="{{ $wire }}" fill="none" stroke="#2a4030" stroke-width="2.4" stroke-linecap="round" />
        <path d="{{ $wire }}" fill="none" stroke="#4d6a52" stroke-width="0.75" stroke-linecap="round" opacity="0.5" />

        @foreach ($bulbs as $bulb)
            <g transform="translate({{ $bulb['x'] }} {{ $bulb['y'] }})">
                <g
                    class="christmas-bulb"
                    style="animation-delay: {{ $bulb['delay'] }}; animation-duration: {{ $bulb['duration'] }}"
                >
                    <ellipse
                        class="christmas-bulb-glow"
                        cx="0"
                        cy="30"
                        rx="15"
                        ry="17"
                        fill="{{ $bulb['color'] }}"
                        style="animation-delay: {{ $bulb['delay'] }}"
                    />
                    <path d="M0 0 V10" stroke="#243528" stroke-width="1.2" />
                    <rect x="-3.8" y="9.2" width="7.6" height="7" rx="1.2" fill="#243528" />
                    <rect x="-2.8" y="15.4" width="5.6" height="2.3" rx="0.4" fill="#1a261c" />
                    <path
                        d="M-8.2 20.4 C -8.2 17.2, -4.8 16.1, 0 16.1 C 4.8 16.1, 8.2 17.2, 8.2 20.4 C 8.2 29.2, 5.2 36.2, 0 37.6 C -5.2 36.2, -8.2 29.2, -8.2 20.4 Z"
                        fill="{{ $bulb['color'] }}"
                        stroke="{{ $bulb['warm'] ? '#d7c7a6' : 'none' }}"
                        stroke-width="{{ $bulb['warm'] ? '0.8' : '0' }}"
                    />
                    <ellipse cx="-2.4" cy="23.4" rx="1.7" ry="3.8" fill="#fff" opacity="0.45" />
                </g>
            </g>
        @endforeach

        @foreach ($hats as $hat)
            <g transform="translate({{ $hat['x'] }} {{ $hat['y'] }}) scale(1.22)">
                <g class="christmas-hat" style="animation-delay: {{ $hat['delay'] }}">
                    <path d="M0 0 V16" stroke="#6d6458" stroke-width="1.4" />
                    <path d="M-22 58 C -18 42, -10 24, 0 16 C 8 24, 13 42, 16 58 Z" fill="#c62828" />
                    <path d="M4 28 C 16 20, 34 22, 40 34 C 32 34, 24 40, 16 50 L 8 40 Z" fill="#c62828" />
                    <path d="M0 16 C 8 24, 13 42, 16 58 L 8 58 C 7 42, 4 26, 0 16 Z" fill="#9b1f28" opacity="0.2" />
                    <rect x="-26" y="54" width="46" height="15" rx="7.5" fill="#fffdf8" stroke="#d8cbb8" stroke-width="1.1" />
                    <circle cx="42" cy="32" r="9.5" fill="#fffdf8" stroke="#d8cbb8" stroke-width="1.1" />
                </g>
            </g>
        @endforeach
    </svg>
</div>
