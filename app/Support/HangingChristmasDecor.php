<?php

namespace App\Support;

class HangingChristmasDecor
{
    /**
     * @var list<array{p0: array{x: float, y: float}, p1: array{x: float, y: float}, p2: array{x: float, y: float}, p3: array{x: float, y: float}}>
     */
    private const WIRE_SEGMENTS = [
        [
            'p0' => ['x' => -8, 'y' => 26],
            'p1' => ['x' => 150, 'y' => 26],
            'p2' => ['x' => 210, 'y' => 72],
            'p3' => ['x' => 390, 'y' => 68],
        ],
        [
            'p0' => ['x' => 390, 'y' => 68],
            'p1' => ['x' => 530, 'y' => 64],
            'p2' => ['x' => 590, 'y' => 22],
            'p3' => ['x' => 760, 'y' => 24],
        ],
        [
            'p0' => ['x' => 760, 'y' => 24],
            'p1' => ['x' => 900, 'y' => 26],
            'p2' => ['x' => 980, 'y' => 74],
            'p3' => ['x' => 1208, 'y' => 30],
        ],
    ];

    /**
     * @var list<string>
     */
    private const BULB_COLORS = ['#c93a32', '#e2a01a', '#f4ead4', '#2f7d45', '#d4652a', '#3d7ea6'];

    /**
     * @var list<array{segment: int, t: float}>
     */
    private const BULB_STOPS = [
        ['segment' => 0, 't' => 0.14],
        ['segment' => 0, 't' => 0.32],
        ['segment' => 0, 't' => 0.78],
        ['segment' => 0, 't' => 0.94],
        ['segment' => 1, 't' => 0.12],
        ['segment' => 1, 't' => 0.3],
        ['segment' => 1, 't' => 0.76],
        ['segment' => 1, 't' => 0.92],
        ['segment' => 2, 't' => 0.1],
        ['segment' => 2, 't' => 0.28],
        ['segment' => 2, 't' => 0.72],
        ['segment' => 2, 't' => 0.9],
    ];

    /**
     * @var list<array{segment: int, t: float, delay: string}>
     */
    private const HAT_STOPS = [
        ['segment' => 0, 't' => 0.55, 'delay' => '0s'],
        ['segment' => 1, 't' => 0.53, 'delay' => '0.8s'],
        ['segment' => 2, 't' => 0.5, 'delay' => '1.5s'],
    ];

    public static function wirePath(): string
    {
        return collect(self::WIRE_SEGMENTS)
            ->map(function (array $segment, int $index): string {
                $start = $index === 0
                    ? 'M'.$segment['p0']['x'].' '.$segment['p0']['y']
                    : '';

                return trim($start.' C '.$segment['p1']['x'].' '.$segment['p1']['y'].', '.$segment['p2']['x'].' '.$segment['p2']['y'].', '.$segment['p3']['x'].' '.$segment['p3']['y']);
            })
            ->implode(' ');
    }

    /**
     * @return list<array{x: float, y: float, color: string, delay: string, duration: string, warm: bool}>
     */
    public static function bulbs(): array
    {
        return collect(self::BULB_STOPS)
            ->map(function (array $stop, int $index): array {
                $point = self::cubicPoint(self::WIRE_SEGMENTS[$stop['segment']], $stop['t']);
                $color = self::BULB_COLORS[$index % count(self::BULB_COLORS)];

                return [
                    'x' => $point['x'],
                    'y' => $point['y'],
                    'color' => $color,
                    'delay' => ($index * 0.18).'s',
                    'duration' => (3.2 + ($index % 5) * 0.28).'s',
                    'warm' => $color === '#f4ead4',
                ];
            })
            ->all();
    }

    /**
     * @return list<array{x: float, y: float, delay: string}>
     */
    public static function hats(): array
    {
        return collect(self::HAT_STOPS)
            ->map(function (array $hat): array {
                $point = self::cubicPoint(self::WIRE_SEGMENTS[$hat['segment']], $hat['t']);

                return [
                    'x' => $point['x'],
                    'y' => $point['y'],
                    'delay' => $hat['delay'],
                ];
            })
            ->all();
    }

    /**
     * @param  array{p0: array{x: float, y: float}, p1: array{x: float, y: float}, p2: array{x: float, y: float}, p3: array{x: float, y: float}}  $segment
     * @return array{x: float, y: float}
     */
    private static function cubicPoint(array $segment, float $t): array
    {
        $inverse = 1 - $t;

        return [
            'x' => ($inverse ** 3) * $segment['p0']['x']
                + 3 * ($inverse ** 2) * $t * $segment['p1']['x']
                + 3 * $inverse * ($t ** 2) * $segment['p2']['x']
                + ($t ** 3) * $segment['p3']['x'],
            'y' => ($inverse ** 3) * $segment['p0']['y']
                + 3 * ($inverse ** 2) * $t * $segment['p1']['y']
                + 3 * $inverse * ($t ** 2) * $segment['p2']['y']
                + ($t ** 3) * $segment['p3']['y'],
        ];
    }
}
