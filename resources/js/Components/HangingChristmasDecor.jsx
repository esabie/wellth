const WIRE_SEGMENTS = [
    {
        p0: { x: -8, y: 26 },
        p1: { x: 150, y: 26 },
        p2: { x: 210, y: 72 },
        p3: { x: 390, y: 68 },
    },
    {
        p0: { x: 390, y: 68 },
        p1: { x: 530, y: 64 },
        p2: { x: 590, y: 22 },
        p3: { x: 760, y: 24 },
    },
    {
        p0: { x: 760, y: 24 },
        p1: { x: 900, y: 26 },
        p2: { x: 980, y: 74 },
        p3: { x: 1208, y: 30 },
    },
];

const BULB_COLORS = ['#c93a32', '#e2a01a', '#f4ead4', '#2f7d45', '#d4652a', '#3d7ea6'];

const BULB_STOPS = [
    { segment: 0, t: 0.14 },
    { segment: 0, t: 0.32 },
    { segment: 0, t: 0.78 },
    { segment: 0, t: 0.94 },
    { segment: 1, t: 0.12 },
    { segment: 1, t: 0.3 },
    { segment: 1, t: 0.76 },
    { segment: 1, t: 0.92 },
    { segment: 2, t: 0.1 },
    { segment: 2, t: 0.28 },
    { segment: 2, t: 0.72 },
    { segment: 2, t: 0.9 },
];

const HAT_STOPS = [
    { segment: 0, t: 0.55, delay: '0s' },
    { segment: 1, t: 0.53, delay: '0.8s' },
    { segment: 2, t: 0.5, delay: '1.5s' },
];

function cubicPoint(segment, t) {
    const inverse = 1 - t;
    const { p0, p1, p2, p3 } = segment;

    return {
        x:
            inverse ** 3 * p0.x +
            3 * inverse ** 2 * t * p1.x +
            3 * inverse * t ** 2 * p2.x +
            t ** 3 * p3.x,
        y:
            inverse ** 3 * p0.y +
            3 * inverse ** 2 * t * p1.y +
            3 * inverse * t ** 2 * p2.y +
            t ** 3 * p3.y,
    };
}

function wirePath() {
    return WIRE_SEGMENTS.map((segment, index) => {
        const { p0, p1, p2, p3 } = segment;
        const start = index === 0 ? `M${p0.x} ${p0.y}` : '';

        return `${start} C ${p1.x} ${p1.y}, ${p2.x} ${p2.y}, ${p3.x} ${p3.y}`;
    }).join(' ');
}

const WIRE = wirePath();

function Bulb({ x, y, color, delay, duration }) {
    const isWarmWhite = color === '#f4ead4';

    return (
        <g transform={`translate(${x} ${y})`}>
            <g
                className="christmas-bulb"
                style={{ animationDelay: delay, animationDuration: duration }}
            >
                <ellipse
                    className="christmas-bulb-glow"
                    cx="0"
                    cy="30"
                    rx="15"
                    ry="17"
                    fill={color}
                    style={{ animationDelay: delay }}
                />
                <path d="M0 0 V10" stroke="#243528" strokeWidth="1.2" />
                <rect x="-3.8" y="9.2" width="7.6" height="7" rx="1.2" fill="#243528" />
                <rect x="-2.8" y="15.4" width="5.6" height="2.3" rx="0.4" fill="#1a261c" />
                <path
                    d="M-8.2 20.4 C -8.2 17.2, -4.8 16.1, 0 16.1 C 4.8 16.1, 8.2 17.2, 8.2 20.4 C 8.2 29.2, 5.2 36.2, 0 37.6 C -5.2 36.2, -8.2 29.2, -8.2 20.4 Z"
                    fill={color}
                    stroke={isWarmWhite ? '#d7c7a6' : 'none'}
                    strokeWidth={isWarmWhite ? 0.8 : 0}
                />
                <ellipse cx="-2.4" cy="23.4" rx="1.7" ry="3.8" fill="#fff" opacity="0.45" />
            </g>
        </g>
    );
}

function SantaHat({ x, y, delay }) {
    return (
        <g transform={`translate(${x} ${y}) scale(1.22)`}>
            <g className="christmas-hat" style={{ animationDelay: delay }}>
                <path d="M0 0 V16" stroke="#6d6458" strokeWidth="1.4" />
                <path
                    d="M-22 58 C -18 42, -10 24, 0 16 C 8 24, 13 42, 16 58 Z"
                    fill="#c62828"
                />
                <path
                    d="M4 28 C 16 20, 34 22, 40 34 C 32 34, 24 40, 16 50 L 8 40 Z"
                    fill="#c62828"
                />
                <path d="M0 16 C 8 24, 13 42, 16 58 L 8 58 C 7 42, 4 26, 0 16 Z" fill="#9b1f28" opacity="0.2" />
                <rect
                    x="-26"
                    y="54"
                    width="46"
                    height="15"
                    rx="7.5"
                    fill="#fffdf8"
                    stroke="#d8cbb8"
                    strokeWidth="1.1"
                />
                <circle cx="42" cy="32" r="9.5" fill="#fffdf8" stroke="#d8cbb8" strokeWidth="1.1" />
            </g>
        </g>
    );
}

export default function HangingChristmasDecor({ showHats = true }) {
    return (
        <svg
            aria-hidden="true"
            className="pointer-events-none absolute inset-x-0 top-0 h-auto w-full"
            viewBox={showHats ? '0 0 1200 188' : '0 0 1200 120'}
            preserveAspectRatio="xMidYMin meet"
        >
            <path
                d={WIRE}
                fill="none"
                stroke="#1c2b20"
                strokeWidth="3.2"
                strokeLinecap="round"
                opacity="0.16"
                transform="translate(0 1.5)"
            />
            <path d={WIRE} fill="none" stroke="#2a4030" strokeWidth="2.4" strokeLinecap="round" />
            <path d={WIRE} fill="none" stroke="#4d6a52" strokeWidth="0.75" strokeLinecap="round" opacity="0.5" />
            {BULB_STOPS.map((stop, index) => {
                const point = cubicPoint(WIRE_SEGMENTS[stop.segment], stop.t);

                return (
                    <Bulb
                        key={`${stop.segment}-${stop.t}`}
                        x={point.x}
                        y={point.y}
                        color={BULB_COLORS[index % BULB_COLORS.length]}
                        delay={`${index * 0.18}s`}
                        duration={`${3.2 + (index % 5) * 0.28}s`}
                    />
                );
            })}
            {showHats &&
                HAT_STOPS.map((hat) => {
                    const point = cubicPoint(WIRE_SEGMENTS[hat.segment], hat.t);

                    return <SantaHat key={hat.segment} x={point.x} y={point.y} delay={hat.delay} />;
                })}
        </svg>
    );
}
