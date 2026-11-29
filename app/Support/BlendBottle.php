<?php

namespace App\Support;

class BlendBottle
{
    public const POUR_ML = 30;

    public const CAPACITY_ML = 300;

    public static function maxPours(): int
    {
        return intdiv(self::CAPACITY_ML, self::POUR_ML);
    }

    /**
     * @param  list<array{slug: string, name: string}>  $pours
     */
    public function describe(array $pours): string
    {
        $counts = [];

        foreach ($pours as $pour) {
            $slug = $pour['slug'];

            if (! isset($counts[$slug])) {
                $counts[$slug] = [
                    'name' => $pour['name'],
                    'count' => 0,
                ];
            }

            $counts[$slug]['count']++;
        }

        return collect($counts)
            ->map(fn (array $row): string => $row['name'].' × '.$row['count'])
            ->implode(', ');
    }
}
