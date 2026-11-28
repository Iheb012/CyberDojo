<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\BeltState;

final class BeltService
{
    /** @var list<array{name: string, min: int, color: string}> */
    private const BELTS = [
        ['name' => 'Blanche', 'min' => 0, 'color' => '#E2E8F0'],
        ['name' => 'Jaune', 'min' => 100, 'color' => '#FACC15'],
        ['name' => 'Orange', 'min' => 300, 'color' => '#FB923C'],
        ['name' => 'Verte', 'min' => 600, 'color' => '#22C55E'],
        ['name' => 'Bleue', 'min' => 1000, 'color' => '#38BDF8'],
        ['name' => 'Noire', 'min' => 1500, 'color' => '#A78BFA'],
    ];

    public function forPoints(int $points): BeltState
    {
        $points = max(0, $points);
        $current = self::BELTS[0];
        $next = null;

        foreach (self::BELTS as $index => $belt) {
            if ($points >= $belt['min']) {
                $current = $belt;
                $next = self::BELTS[$index + 1] ?? null;
            }
        }

        if ($next === null) {
            return new BeltState($current['name'], $current['color'], $current['min'], null, null, 100, 0);
        }

        $span = max(1, $next['min'] - $current['min']);
        $progress = (int) floor((($points - $current['min']) / $span) * 100);

        return new BeltState(
            $current['name'],
            $current['color'],
            $current['min'],
            $next['name'],
            $next['min'],
            min(100, max(0, $progress)),
            $next['min'] - $points,
        );
    }
}
