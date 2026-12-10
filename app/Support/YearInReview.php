<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class YearInReview
{
    /**
     * A band is only announced when more people ordered than the band holds.
     *
     * @var list<int>
     */
    private const BANDS = [5, 10, 15, 20, 25];

    /** A chase card only shows when the next band is within this much. */
    private const CLOSE_GAP_ML = 1800;

    private const SHOT_ML = 60;

    /**
     * Taste lines already used for these formulas. Anything else gets a plain fallback.
     *
     * @var array<string, string>
     */
    private const LINES = [
        'Ginja' => 'Lemon and ginger, with a clean cayenne finish.',
        'Glow Getter' => 'Turmeric and carrot, the one you reached for most.',
        'Ruby Rush' => 'Beetroot, for the days that needed a lift.',
        'Crave Control' => 'Apple, cucumber, and mint.',
        'Belly Reset' => 'Pineapple, cucumber, and celery.',
        'ABC' => 'Apple, beetroot, and carrot.',
    ];

    public function __construct(
        private PackingReport $packing,
        private FormulaCatalog $formulas,
    ) {}

    /**
     * @return array{
     *     year: int,
     *     first_name: string,
     *     orders: int,
     *     bottles: int,
     *     favorite: string|null,
     *     slides: list<array{
     *         key: string,
     *         tone: string,
     *         kicker: string,
     *         title: string,
     *         body: string,
     *         stat: string|null,
     *         image: string|null,
     *         href: string|null,
     *         href_label: string|null
     *     }>
     * }|null
     */
    public function forPhone(string $phone, ?int $year = null): ?array
    {
        $normalized = PhoneNumber::normalize($phone);

        if (strlen($normalized) < 10) {
            return null;
        }

        $year ??= (int) now()->year;
        $orders = $this->orders($normalized, $year);

        if ($orders->isEmpty()) {
            return null;
        }

        return $this->present($orders, $year, $normalized);
    }

    /**
     * @return Collection<int, Order>
     */
    private function orders(string $phone, int $year): Collection
    {
        return $this->paidInYear($year)
            ->with('items')
            ->where('customer_phone_normalized', $phone)
            ->orderByRaw('coalesce(paid_at, created_at)')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, string>
     */
    public function customerPhones(int $year): Collection
    {
        return $this->paidInYear($year)
            ->distinct()
            ->orderBy('customer_phone_normalized')
            ->pluck('customer_phone_normalized');
    }

    /**
     * @return Builder<Order>
     */
    private function paidInYear(int $year): Builder
    {
        $from = Carbon::create($year, 1, 1)->startOfYear();
        $until = $from->copy()->endOfYear();

        return Order::query()
            ->whereNotNull('customer_phone_normalized')
            ->where('customer_phone_normalized', '!=', '')
            ->whereIn('status', [
                OrderStatus::Paid,
                OrderStatus::Preparing,
                OrderStatus::Shipped,
                OrderStatus::Delivered,
            ])
            ->where(function ($query) use ($from, $until): void {
                $query->whereBetween('paid_at', [$from, $until])
                    ->orWhere(function ($query) use ($from, $until): void {
                        $query->whereNull('paid_at')
                            ->whereBetween('created_at', [$from, $until]);
                    });
            });
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array{
     *     year: int,
     *     first_name: string,
     *     orders: int,
     *     bottles: int,
     *     favorite: string|null,
     *     slides: list<array{
     *         key: string,
     *         tone: string,
     *         kicker: string,
     *         title: string,
     *         body: string,
     *         stat: string|null,
     *         image: string|null,
     *         href: string|null,
     *         href_label: string|null
     *     }>
     * }
     */
    private function present(Collection $orders, int $year, string $phone): array
    {
        /** @var array<string, int> $formulas */
        $formulas = [];
        /** @var array<string, array{bottles: int, millilitres: int}> $large */
        $large = [];
        /** @var array<string, int> $pours */
        $pours = [];
        /** @var array<string, int> $bottlesByMonth */
        $bottlesByMonth = [];
        $blendBottles = 0;
        $sizes = $this->bottleSizes($orders);

        foreach ($orders as $order) {
            $month = ($order->paid_at ?? $order->created_at)->format('Y-m');
            $monthBottles = 0;

            foreach ($order->items as $item) {
                if ($item->quantity < 1) {
                    continue;
                }

                $millilitres = $this->bottleMillilitres($item, $sizes);

                if ($millilitres !== null && $millilitres > 60) {
                    $name = trim($item->product_name) !== '' ? $item->product_name : 'Larger bottle';
                    $large[$name]['bottles'] = ($large[$name]['bottles'] ?? 0) + $item->quantity;
                    $large[$name]['millilitres'] = $millilitres;
                    $monthBottles += $item->quantity;

                    if ($item->product_slug === 'custom-blend') {
                        $blendBottles += $item->quantity;
                        $this->addPours($pours, $item->blend, $item->quantity);
                    }

                    continue;
                }

                foreach ($this->packing->itemDetails($item)['formulas'] as $name => $count) {
                    if ($count < 1) {
                        continue;
                    }

                    $formulas[$name] = ($formulas[$name] ?? 0) + $count;
                    $monthBottles += $count;
                }
            }

            $bottlesByMonth[$month] = ($bottlesByMonth[$month] ?? 0) + $monthBottles;
        }

        $ranked = collect($formulas)
            ->map(fn (int $bottles, string $name): array => [
                'name' => $name,
                'bottles' => $bottles,
            ])
            ->sort(fn (array $left, array $right): int => [$right['bottles'], $left['name']] <=> [$left['bottles'], $right['name']])
            ->values();

        $shotBottles = (int) $ranked->sum('bottles');
        $largeRanked = collect($large)
            ->map(fn (array $row, string $name): array => [
                'name' => $name,
                'bottles' => $row['bottles'],
                'millilitres' => $row['millilitres'],
            ])
            ->sort(fn (array $left, array $right): int => [$right['bottles'], $left['name']] <=> [$left['bottles'], $right['name']])
            ->values();
        $favorite = $ranked->first();
        $latest = $orders->last();
        $firstName = $this->firstName((string) $latest?->customer_name);
        $started = $orders->first();
        $startedAt = $started->paid_at ?? $started->created_at;

        return [
            'year' => $year,
            'first_name' => $firstName,
            'orders' => $orders->count(),
            'bottles' => $shotBottles,
            'favorite' => $favorite['name'] ?? null,
            'slides' => $this->slides(
                year: $year,
                firstName: $firstName,
                orderCount: $orders->count(),
                shotBottles: $shotBottles,
                ranked: $ranked,
                large: $largeRanked,
                blendBottles: $blendBottles,
                topPour: $this->topPour($pours),
                startedAt: $startedAt,
                busiestMonth: $this->busiestMonth($bottlesByMonth),
                rank: $this->leaderboardSlide($phone, $year),
            ),
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return Collection<string, string|null>
     */
    private function bottleSizes(Collection $orders): Collection
    {
        $slugs = $orders
            ->flatMap(fn (Order $order) => $order->items->pluck('product_slug'))
            ->filter(fn (mixed $slug): bool => is_string($slug) && $slug !== '')
            ->unique()
            ->values();

        if ($slugs->isEmpty()) {
            return collect();
        }

        return Product::query()
            ->whereIn('slug', $slugs)
            ->pluck('bottle_size', 'slug');
    }

    /**
     * Millilitres for one physical bottle, when the item is not a pack of 60ml shots.
     *
     * @param  Collection<string, string|null>  $sizes
     */
    private function bottleMillilitres(OrderItem $item, Collection $sizes): ?int
    {
        if ($item->product_slug === 'custom-blend') {
            return BlendBottle::CAPACITY_ML;
        }

        $recorded = $this->singleBottleMillilitres($sizes->get($item->product_slug));

        if ($recorded !== null) {
            return $recorded;
        }

        if (in_array($item->product_slug, [Product::CLOUDY_CARROT_SLUG, Product::TIGERNUT_SLUG], true)) {
            return BlendBottle::CAPACITY_ML;
        }

        return null;
    }

    private function singleBottleMillilitres(mixed $bottleSize): ?int
    {
        if (! is_string($bottleSize)) {
            return null;
        }

        if (preg_match('/^\s*(\d+)\s*ml\s*$/i', $bottleSize, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * @param  array<string, int>  $pours
     * @param  array<int, mixed>|null  $blend
     */
    private function addPours(array &$pours, ?array $blend, int $quantity): void
    {
        if ($blend === null) {
            return;
        }

        foreach ($blend as $pour) {
            if (! is_array($pour)) {
                continue;
            }

            $name = trim((string) ($pour['name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $pours[$name] = ($pours[$name] ?? 0) + $quantity;
        }
    }

    /**
     * @param  array<string, int>  $pours
     */
    private function topPour(array $pours): ?string
    {
        if ($pours === []) {
            return null;
        }

        arsort($pours);

        return (string) array_key_first($pours);
    }

    /**
     * @param  array<string, int>  $bottlesByMonth
     */
    private function busiestMonth(array $bottlesByMonth): ?Carbon
    {
        if (count($bottlesByMonth) < 2) {
            return null;
        }

        arsort($bottlesByMonth);
        $counts = array_values($bottlesByMonth);

        if ($counts[0] === $counts[1]) {
            return null;
        }

        return Carbon::createFromFormat('Y-m', (string) array_key_first($bottlesByMonth))->startOfMonth();
    }

    private function firstName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $first = trim((string) ($parts[0] ?? ''));

        if ($first === '') {
            return '';
        }

        return mb_convert_case(mb_strtolower($first), MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * @param  Collection<int, array{name: string, bottles: int}>  $ranked
     * @param  Collection<int, array{name: string, bottles: int, millilitres: int}>  $large
     * @param  array{
     *     key: string,
     *     tone: string,
     *     kicker: string,
     *     title: string,
     *     body: string,
     *     stat: string|null,
     *     image: string|null,
     *     href: string|null,
     *     href_label: string|null
     * }|null  $rank
     * @return list<array{
     *     key: string,
     *     tone: string,
     *     kicker: string,
     *     title: string,
     *     body: string,
     *     stat: string|null,
     *     image: string|null,
     *     href: string|null,
     *     href_label: string|null
     * }>
     */
    private function slides(
        int $year,
        string $firstName,
        int $orderCount,
        int $shotBottles,
        Collection $ranked,
        Collection $large,
        int $blendBottles,
        ?string $topPour,
        Carbon $startedAt,
        ?Carbon $busiestMonth,
        ?array $rank,
    ): array {
        $favorite = $ranked->first();
        $slides = [];

        $slides[] = $this->slide(
            key: 'open',
            tone: 'forest',
            kicker: 'Wellth Wrapped',
            title: $firstName === '' ? 'This was your '.$year.'.' : $firstName.', this was your '.$year.'.',
            body: $large->isEmpty()
                ? 'The little bottles. Every one that made it home.'
                : 'Shots and the big bottles. Every one that made it home.',
        );

        $slides[] = $this->slide(
            key: 'orders',
            tone: 'punch',
            kicker: (string) $year,
            title: $orderCount === 1 ? 'order' : 'orders',
            body: $orderCount === 1
                ? 'Once. It still counts.'
                : 'You kept coming back.',
            stat: (string) $orderCount,
        );

        if ($shotBottles > 0) {
            $slides[] = $this->slide(
                key: 'bottles',
                tone: 'ink',
                kicker: 'The shots',
                title: $shotBottles === 1 ? 'little bottle' : 'little bottles',
                body: '60ml. No mixer.',
                stat: (string) $shotBottles,
            );
        }

        if ($large->isNotEmpty()) {
            $slides[] = $this->largeBottleSlide($large, $blendBottles, $topPour);
        }

        if (is_array($favorite)) {
            $formula = $this->formulas->all()->firstWhere('name', $favorite['name']);

            $slides[] = $this->slide(
                key: 'favorite',
                tone: 'cream',
                kicker: 'Top of your year',
                title: $favorite['name'],
                body: self::LINES[$favorite['name']] ?? 'You kept coming back to this one.',
                stat: $favorite['bottles'].' '.($favorite['bottles'] === 1 ? 'bottle' : 'bottles'),
                image: is_array($formula) ? ($formula['image'] ?? null) : null,
            );
        }

        if ($ranked->count() > 1) {
            $names = $ranked->pluck('name');
            $shown = $names->take(3)->values();
            $extra = $names->count() - $shown->count();
            $list = $shown->join(', ', ' and ');

            if ($extra > 0) {
                $list .= ', plus '.$extra.' more';
            }

            $slides[] = $this->slide(
                key: 'range',
                tone: 'leaf',
                kicker: 'You got around',
                title: $ranked->count() === 1 ? 'formula' : 'formulas',
                body: $list.'.',
                stat: (string) $ranked->count(),
            );
        }

        $slides[] = $this->slide(
            key: 'started',
            tone: 'forest',
            kicker: 'The first one',
            title: 'It started in '.$startedAt->format('F').'.',
            body: $startedAt->format('j F').'. The first paid one.',
        );

        if ($busiestMonth !== null && $busiestMonth->format('Y-m') !== $startedAt->format('Y-m')) {
            $slides[] = $this->slide(
                key: 'busiest',
                tone: 'punch',
                kicker: 'The big month',
                title: $busiestMonth->format('F').' was the one.',
                body: 'Nothing else this year came close.',
            );
        }

        if ($rank !== null) {
            $slides[] = $rank;
        }

        $slides[] = $this->slide(
            key: 'close',
            tone: 'cream',
            kicker: 'Wellth',
            title: 'Same time next year.',
            body: 'The bottles will be waiting.',
            href: route('shop.index'),
            hrefLabel: 'Shop the ritual',
        );

        return $slides;
    }

    /**
     * @return array{
     *     key: string,
     *     tone: string,
     *     kicker: string,
     *     title: string,
     *     body: string,
     *     stat: string|null,
     *     image: string|null,
     *     href: string|null,
     *     href_label: string|null
     * }|null
     */
    private function leaderboardSlide(string $phone, int $year): ?array
    {
        /** @var Collection<string, int> $totals */
        $totals = $this->customerMillilitres($year)->sortDesc();
        $count = $totals->count();
        $mine = (int) $totals->get($phone, 0);
        $bands = collect(self::BANDS)
            ->filter(fn (int $band): bool => $band < $count)
            ->values();

        if ($bands->isEmpty()) {
            return null;
        }

        /** @var list<int> $ranked */
        $ranked = $totals->values()->all();
        $place = null;

        foreach ($bands as $band) {
            if ($mine >= $ranked[$band - 1]) {
                $place = $band;
                break;
            }
        }

        $next = $place === null
            ? $bands->last()
            : $bands->reverse()->first(fn (int $band): bool => $band < $place);
        $gap = is_int($next) ? $ranked[$next - 1] - $mine : 0;
        $close = is_int($next) && $gap > 0 && $gap <= self::CLOSE_GAP_ML;

        if ($place === null && ! $close) {
            return null;
        }

        if ($place !== null && ! $close) {
            return $this->slide(
                key: 'rank',
                tone: 'punch',
                kicker: 'The leaderboard',
                title: 'Top '.$place,
                body: $place === 5
                    ? 'You took home more Wellth than almost anyone. Hold it.'
                    : 'You took home more Wellth than most people this year.',
            );
        }

        $shots = (int) ceil($gap / self::SHOT_ML);
        $away = $shots === 1 ? '1 shot' : $shots.' shots';

        if ($place !== null) {
            return $this->slide(
                key: 'rank',
                tone: 'punch',
                kicker: 'The leaderboard',
                title: 'Top '.$place,
                body: $away.' from the top '.$next.'. One more order could do it.',
            );
        }

        return $this->slide(
            key: 'rank',
            tone: 'punch',
            kicker: 'The leaderboard',
            title: $shots === 1 ? 'shot away' : 'shots away',
            body: 'That is the top '.$next.'. One more order could do it.',
            stat: (string) $shots,
        );
    }

    /**
     * @return Collection<string, int>
     */
    private function customerMillilitres(int $year): Collection
    {
        $orders = $this->paidInYear($year)->with('items')->get();
        $sizes = $this->bottleSizes($orders);
        /** @var array<string, int> $totals */
        $totals = [];

        foreach ($orders as $order) {
            $phone = (string) $order->customer_phone_normalized;
            $totals[$phone] = ($totals[$phone] ?? 0) + $this->orderMillilitres($order, $sizes);
        }

        return collect($totals);
    }

    /**
     * @param  Collection<string, string|null>  $sizes
     */
    private function orderMillilitres(Order $order, Collection $sizes): int
    {
        $millilitres = 0;

        foreach ($order->items as $item) {
            $millilitres += $this->itemMillilitres($item, $sizes);
        }

        return $millilitres;
    }

    /**
     * @param  Collection<string, string|null>  $sizes
     */
    private function itemMillilitres(OrderItem $item, Collection $sizes): int
    {
        if ($item->quantity < 1) {
            return 0;
        }

        $each = $this->bottleMillilitres($item, $sizes);

        if ($each !== null && $each > self::SHOT_ML) {
            return $each * $item->quantity;
        }

        return array_sum($this->packing->itemDetails($item)['formulas']) * self::SHOT_ML;
    }

    /**
     * @param  Collection<int, array{name: string, bottles: int, millilitres: int}>  $large
     * @return array{
     *     key: string,
     *     tone: string,
     *     kicker: string,
     *     title: string,
     *     body: string,
     *     stat: string|null,
     *     image: string|null,
     *     href: string|null,
     *     href_label: string|null
     * }
     */
    private function largeBottleSlide(Collection $large, int $blendBottles, ?string $topPour): array
    {
        $count = (int) $large->sum('bottles');
        $onlyBlends = $blendBottles === $count;
        $sizes = $large->pluck('millilitres')->unique()->values();
        $names = $large->pluck('name')->values();
        $shown = $names->take(3);
        $list = $shown->join(', ', ' and ');
        $extra = $names->count() - $shown->count();

        if ($extra > 0) {
            $list .= ', plus '.$extra.' more';
        }

        $sizeLine = $sizes->count() === 1
            ? $sizes->first().' millilitres each.'
            : $large
                ->map(fn (array $row): string => $row['name'].' at '.$row['millilitres'].'ml')
                ->join(', ', ' and ')
                .'.';

        if ($onlyBlends) {
            $body = $sizeLine;

            if ($topPour !== null) {
                $body .= ' '.$topPour.' showed up the most.';
            } else {
                $body .= ' You filled the bottle yourself.';
            }

            return $this->slide(
                key: 'large',
                tone: 'leaf',
                kicker: 'Your own mix',
                title: $count === 1 ? 'custom blend' : 'custom blends',
                body: $body,
                stat: (string) $count,
            );
        }

        $body = $list.'. '.$sizeLine;

        if ($blendBottles > 0 && $topPour !== null) {
            $body .= ' '.$topPour.' led the custom blends.';
        }

        return $this->slide(
            key: 'large',
            tone: 'leaf',
            kicker: 'Larger bottles',
            title: $count === 1 ? 'bottle' : 'bottles',
            body: $body,
            stat: (string) $count,
        );
    }

    /**
     * @return array{
     *     key: string,
     *     tone: string,
     *     kicker: string,
     *     title: string,
     *     body: string,
     *     stat: string|null,
     *     image: string|null,
     *     href: string|null,
     *     href_label: string|null
     * }
     */
    private function slide(
        string $key,
        string $tone,
        string $kicker,
        string $title,
        string $body,
        ?string $stat = null,
        ?string $image = null,
        ?string $href = null,
        ?string $hrefLabel = null,
    ): array {
        return [
            'key' => $key,
            'tone' => $tone,
            'kicker' => $kicker,
            'title' => $title,
            'body' => $body,
            'stat' => $stat,
            'image' => $image,
            'href' => $href,
            'href_label' => $hrefLabel,
        ];
    }
}
