<?php

namespace App\Services\Restaurant;

/**
 * Čistá logika rezervací (bez databáze): časy jsou minuty od půlnoci.
 * Díky tomu jde snadno otestovat a použít v adminu i na webu.
 */
final class SlotCalculator
{
    public static function toMinutes(?string $time): ?int
    {
        if ($time === null || $time === '') {
            return null;
        }
        $parts = explode(':', $time);

        return ((int) $parts[0]) * 60 + (int) ($parts[1] ?? 0);
    }

    public static function fromMinutes(int $minutes): string
    {
        $minutes = max(0, min($minutes, 24 * 60 - 1));

        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    public static function overlaps(int $aFrom, int $aTo, int $bFrom, int $bTo): bool
    {
        return $aFrom < $bTo && $bFrom < $aTo;
    }

    /**
     * Časy, na které lze rezervovat: od otevření po (zavření − poslední rezervace před zavřením).
     *
     * @return int[]
     */
    public static function slotTimes(int $open, int $close, int $interval, int $lastOffset): array
    {
        $interval = max(5, $interval);
        $last = $close - max(0, $lastOffset);
        $times = [];
        for ($t = $open; $t <= $last; $t += $interval) {
            $times[] = $t;
        }

        return $times;
    }

    /**
     * ID stolů obsazených v daném intervalu.
     *
     * @param  array<int, array{tables: int[]|null, from: int, to: int}>  $busy  tables = null znamená celou restauraci
     * @param  int[]  $allTableIds
     * @return int[]
     */
    public static function busyTableIds(array $busy, int $from, int $to, array $allTableIds): array
    {
        $ids = [];
        foreach ($busy as $item) {
            if (! self::overlaps($from, $to, $item['from'], $item['to'])) {
                continue;
            }
            $ids = array_merge($ids, $item['tables'] === null ? $allTableIds : $item['tables']);
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * Najde nejvhodnější volný stůl: nejmenší, kam se skupina vejde.
     * Když se nevejde k jednomu stolu, zkusí spojit dva volné stoly ve stejném prostoru.
     *
     * @param  array<int, array{id: int, seats: int, position?: int, location?: ?string}>  $tables
     * @param  int[]  $busyIds
     * @return array{table_id: int, extra: int[]}|null
     */
    public static function pickTables(array $tables, int $guests, array $busyIds, bool $allowCombine = true): ?array
    {
        $free = array_values(array_filter($tables, fn ($t) => ! in_array((int) $t['id'], $busyIds, true)));

        $single = array_values(array_filter($free, fn ($t) => (int) $t['seats'] >= $guests));
        usort($single, fn ($a, $b) => [$a['seats'], $a['position'] ?? 0, $a['id']] <=> [$b['seats'], $b['position'] ?? 0, $b['id']]);
        if ($single) {
            return ['table_id' => (int) $single[0]['id'], 'extra' => []];
        }

        if (! $allowCombine) {
            return null;
        }

        $best = null;
        $count = count($free);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = $free[$i];
                $b = $free[$j];
                if (($a['location'] ?? '') !== ($b['location'] ?? '')) {
                    continue;
                }
                $sum = (int) $a['seats'] + (int) $b['seats'];
                if ($sum < $guests) {
                    continue;
                }
                $key = [$sum, ($a['position'] ?? 0) + ($b['position'] ?? 0)];
                if ($best === null || $key < $best['key']) {
                    $first = (int) $a['seats'] >= (int) $b['seats'] ? $a : $b;
                    $second = $first === $a ? $b : $a;
                    $best = ['key' => $key, 'table_id' => (int) $first['id'], 'extra' => [(int) $second['id']]];
                }
            }
        }

        return $best ? ['table_id' => $best['table_id'], 'extra' => $best['extra']] : null;
    }

    /**
     * Počet hostů, kteří jsou v restauraci v daném intervalu.
     *
     * @param  array<int, array{from: int, to: int, guests: int}>  $reservations
     */
    public static function guestsInWindow(array $reservations, int $from, int $to): int
    {
        $sum = 0;
        foreach ($reservations as $r) {
            if (self::overlaps($from, $to, $r['from'], $r['to'])) {
                $sum += (int) $r['guests'];
            }
        }

        return $sum;
    }

    /**
     * Nejvyšší počet hostů současně přítomných v intervalu.
     *
     * @param  array<int, array{from: int, to: int, guests: int}>  $reservations
     */
    public static function peakGuests(array $reservations, int $from, int $to): int
    {
        $points = [$from];
        foreach ($reservations as $r) {
            if ($r['from'] > $from && $r['from'] < $to) {
                $points[] = $r['from'];
            }
        }
        $peak = 0;
        foreach ($points as $point) {
            $peak = max($peak, self::guestsInWindow($reservations, $point, $point + 1));
        }

        return $peak;
    }

    /**
     * Volné časy pro skupinu.
     *
     * @param  int[]  $times
     * @param  array  $tables  viz pickTables
     * @param  array  $busy  viz busyTableIds
     * @param  array  $reservations  viz guestsInWindow
     * @param  int|null  $earliest  dřívější časy nejsou k dispozici (minimální předstih)
     * @return array<int, array{time: string, available: bool, table_id: ?int, extra: int[]}>
     */
    public static function availableSlots(
        array $times,
        int $duration,
        int $guests,
        array $tables,
        array $busy,
        array $reservations,
        ?int $maxGuestsPerSlot = null,
        ?int $earliest = null,
    ): array {
        $allIds = array_map(fn ($t) => (int) $t['id'], $tables);
        $result = [];
        foreach ($times as $time) {
            $from = $time;
            $to = $time + $duration;
            $pick = null;
            $ok = $earliest === null || $from >= $earliest;

            if ($ok && $maxGuestsPerSlot !== null) {
                $ok = self::peakGuests($reservations, $from, $to) + $guests <= $maxGuestsPerSlot;
            }
            if ($ok) {
                $pick = self::pickTables($tables, $guests, self::busyTableIds($busy, $from, $to, $allIds));
                $ok = $pick !== null;
            }

            $result[] = [
                'time' => self::fromMinutes($time),
                'available' => $ok,
                'table_id' => $pick['table_id'] ?? null,
                'extra' => $pick['extra'] ?? [],
            ];
        }

        return $result;
    }
}
