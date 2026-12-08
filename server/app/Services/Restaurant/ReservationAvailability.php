<?php

namespace App\Services\Restaurant;

use App\Models\Restaurant\Reservation;
use App\Models\Restaurant\ReservationSetting;
use App\Models\Restaurant\RestaurantTable;
use App\Models\Restaurant\TableBlock;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Dostupnost stolů pro jeden web: otevírací doba, výjimky, blokace a existující rezervace.
 */
class ReservationAvailability
{
    protected ?array $tablesCache = null;

    public function __construct(
        public readonly int $siteId,
        public readonly ReservationSetting $settings,
    ) {}

    public static function forSite(int $siteId): self
    {
        return new self($siteId, ReservationSetting::forSite($siteId));
    }

    /**
     * Otevírací doba pro konkrétní den (po zohlednění výjimek).
     *
     * @return array{open: int, close: int, note: ?string}|null null = zavřeno
     */
    public function window(Carbon $date): ?array
    {
        $exception = $this->settings->exceptions
            ->first(fn ($e) => $e->date?->toDateString() === $date->toDateString());

        if ($exception) {
            if ($exception->is_closed) {
                return null;
            }
            $open = SlotCalculator::toMinutes($exception->open);
            $close = SlotCalculator::toMinutes($exception->close);
            if ($open !== null && $close !== null && $close > $open) {
                return ['open' => $open, 'close' => $close, 'note' => $exception->note];
            }
        }

        $row = $this->settings->hoursForWeekday($date->isoWeekday());
        if (! $row || ! empty($row['closed'])) {
            return null;
        }
        $open = SlotCalculator::toMinutes($row['open'] ?? null);
        $close = SlotCalculator::toMinutes($row['close'] ?? null);
        if ($open === null || $close === null || $close <= $open) {
            return null;
        }

        return ['open' => $open, 'close' => $close, 'note' => $exception?->note];
    }

    /** Stoly webu (bez stolů v údržbě) jako pole pro SlotCalculator. */
    public function tables(): array
    {
        if ($this->tablesCache !== null) {
            return $this->tablesCache;
        }

        return $this->tablesCache = RestaurantTable::query()
            ->whereRelation('sites', 'site_id', $this->siteId)
            ->where('status', '!=', 'maintenance')
            ->orderBy('position')
            ->get()
            ->map(fn (RestaurantTable $t) => [
                'id' => (int) $t->id,
                'seats' => (int) $t->seats,
                'position' => (int) $t->position,
                'location' => $t->location,
                'number' => $t->number,
                'name' => $t->name,
            ])
            ->all();
    }

    public function tableIds(): array
    {
        return array_map(fn ($t) => $t['id'], $this->tables());
    }

    /** Aktivní rezervace dne (nezrušené, neukončené). */
    public function reservationsFor(Carbon $date, ?int $excludeId = null): Collection
    {
        return Reservation::query()
            ->with('extraTables')
            ->whereRelation('sites', 'site_id', $this->siteId)
            ->where('date', $date->toDateString())
            ->whereNotIn('status', Reservation::INACTIVE_STATUSES)
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->get();
    }

    public function blocksFor(Carbon $date): Collection
    {
        return TableBlock::query()
            ->with('restaurantTable')
            ->where('site_id', $this->siteId)
            ->where('date', $date->toDateString())
            ->orderBy('time_from')
            ->get();
    }

    /** Délka rezervace v minutách (time_to, jinak výchozí délka). */
    public function durationOf(Reservation $reservation): int
    {
        $from = SlotCalculator::toMinutes($reservation->time_from);
        $to = SlotCalculator::toMinutes($reservation->time_to);
        if ($from !== null && $to !== null && $to > $from) {
            return $to - $from;
        }

        return $this->settings->default_duration_minutes;
    }

    /**
     * Obsazenost pro SlotCalculator: rezervace + blokace.
     *
     * @return array{busy: array, reservations: array}
     */
    public function occupancy(Carbon $date, ?int $excludeId = null): array
    {
        $busy = [];
        $reservations = [];
        foreach ($this->reservationsFor($date, $excludeId) as $r) {
            $from = SlotCalculator::toMinutes($r->time_from);
            $to = $from + $this->durationOf($r);
            $busy[] = ['tables' => $r->allTableIds(), 'from' => $from, 'to' => $to];
            $reservations[] = ['from' => $from, 'to' => $to, 'guests' => (int) $r->guests_count];
        }
        foreach ($this->blocksFor($date) as $b) {
            $from = SlotCalculator::toMinutes($b->time_from) ?? 0;
            $to = SlotCalculator::toMinutes($b->time_to) ?? 24 * 60;
            $busy[] = ['tables' => $b->table_id ? [(int) $b->table_id] : null, 'from' => $from, 'to' => $to];
        }

        return ['busy' => $busy, 'reservations' => $reservations];
    }

    /** Nejdřívější čas (v minutách) pro dnešní online rezervaci, jinak null. */
    public function earliestFor(Carbon $date): ?int
    {
        $now = now();
        if (! $date->isSameDay($now)) {
            return $date->lt($now->copy()->startOfDay()) ? 24 * 60 : null;
        }

        return $now->hour * 60 + $now->minute + $this->settings->min_notice_minutes;
    }

    /**
     * Časy pro rezervaci skupiny na daný den.
     *
     * @return array{closed: bool, open: ?string, close: ?string, note: ?string, slots: array}
     */
    public function slots(Carbon $date, int $guests, bool $public = true): array
    {
        $window = $this->window($date);
        if (! $window) {
            return ['closed' => true, 'open' => null, 'close' => null, 'note' => null, 'slots' => []];
        }

        $times = SlotCalculator::slotTimes(
            $window['open'],
            $window['close'],
            $this->settings->slot_interval_minutes,
            $this->settings->last_booking_offset_minutes,
        );
        $occupancy = $this->occupancy($date);

        $slots = SlotCalculator::availableSlots(
            $times,
            $this->settings->default_duration_minutes,
            $guests,
            $this->tables(),
            $occupancy['busy'],
            $occupancy['reservations'],
            $this->settings->max_guests_per_slot,
            $public ? $this->earliestFor($date) : null,
        );

        if ($public) {
            // Webu neprozrazujeme, které stoly jsou volné
            $slots = array_map(fn ($s) => ['time' => $s['time'], 'available' => $s['available']], $slots);
        }

        return [
            'closed' => false,
            'open' => SlotCalculator::fromMinutes($window['open']),
            'close' => SlotCalculator::fromMinutes($window['close']),
            'note' => $window['note'],
            'slots' => $slots,
        ];
    }

    /**
     * Najde stůl (případně dva spojené) pro rezervaci.
     *
     * @return array{table_id: int, extra: int[]}|null
     */
    public function assign(Carbon $date, int $from, int $to, int $guests, ?int $excludeId = null): ?array
    {
        $occupancy = $this->occupancy($date, $excludeId);
        $busyIds = SlotCalculator::busyTableIds($occupancy['busy'], $from, $to, $this->tableIds());

        return SlotCalculator::pickTables($this->tables(), $guests, $busyIds);
    }

    /**
     * Kolize pro zadané stoly a čas (pro varování v adminu).
     *
     * @param  int[]  $tableIds
     * @return array<int, array{type: string, label: string, reservation_id?: int}>
     */
    public function conflicts(Carbon $date, int $from, int $to, array $tableIds, ?int $excludeId = null): array
    {
        $tableIds = array_map('intval', $tableIds);
        $conflicts = [];

        foreach ($this->reservationsFor($date, $excludeId) as $r) {
            $rFrom = SlotCalculator::toMinutes($r->time_from);
            $rTo = $rFrom + $this->durationOf($r);
            if (! SlotCalculator::overlaps($from, $to, $rFrom, $rTo)) {
                continue;
            }
            $shared = array_intersect($tableIds, $r->allTableIds());
            if (! $shared) {
                continue;
            }
            $conflicts[] = [
                'type' => 'reservation',
                'reservation_id' => $r->id,
                'label' => sprintf(
                    '%s %s–%s, %d os. (stůl %s)',
                    $r->guest_full_name,
                    SlotCalculator::fromMinutes($rFrom),
                    SlotCalculator::fromMinutes($rTo),
                    $r->guests_count,
                    $this->tableLabels($shared),
                ),
            ];
        }

        foreach ($this->blocksFor($date) as $b) {
            $bFrom = SlotCalculator::toMinutes($b->time_from) ?? 0;
            $bTo = SlotCalculator::toMinutes($b->time_to) ?? 24 * 60;
            if (! SlotCalculator::overlaps($from, $to, $bFrom, $bTo)) {
                continue;
            }
            if ($b->table_id && ! in_array((int) $b->table_id, $tableIds, true)) {
                continue;
            }
            $conflicts[] = [
                'type' => 'block',
                'label' => sprintf(
                    'Blokace %s%s%s',
                    $b->table_id ? 'stolu '.$this->tableLabels([(int) $b->table_id]) : 'celé restaurace',
                    $b->time_from ? ' '.substr($b->time_from, 0, 5).'–'.substr((string) $b->time_to, 0, 5) : ' (celý den)',
                    $b->reason ? ': '.$b->reason : '',
                ),
            ];
        }

        return $conflicts;
    }

    public function seatsOf(array $tableIds): int
    {
        $tableIds = array_map('intval', $tableIds);

        return array_sum(array_map(
            fn ($t) => in_array($t['id'], $tableIds, true) ? $t['seats'] : 0,
            $this->tables(),
        ));
    }

    public function tableLabels(array $ids): string
    {
        $labels = [];
        foreach ($this->tables() as $t) {
            if (in_array($t['id'], array_map('intval', $ids), true)) {
                $labels[] = $t['number'];
            }
        }

        return $labels ? implode(' + ', $labels) : implode(' + ', $ids);
    }

    /**
     * Kontrola online rezervace z webu.
     *
     * @return string|null chybová hláška pro hosta, nebo null když je vše v pořádku
     */
    public function validatePublic(Carbon $date, int $from, int $guests): ?string
    {
        $s = $this->settings;
        if (! $s->online_enabled) {
            return 'Online rezervace jsou momentálně vypnuté. Zavolejte nám prosím.';
        }
        if ($guests > $s->max_party_size) {
            return "Online lze rezervovat nejvýše pro {$s->max_party_size} osob. Pro větší skupinu nám prosím zavolejte.";
        }
        if ($date->gt(now()->startOfDay()->addDays($s->booking_horizon_days))) {
            return "Rezervovat lze nejvýše {$s->booking_horizon_days} dní dopředu.";
        }
        $window = $this->window($date);
        if (! $window) {
            return 'V tento den máme zavřeno.';
        }
        $times = SlotCalculator::slotTimes($window['open'], $window['close'], $s->slot_interval_minutes, $s->last_booking_offset_minutes);
        if (! in_array($from, $times, true)) {
            return 'Vybraný čas není v nabídce. Vyberte prosím jiný.';
        }
        $earliest = $this->earliestFor($date);
        if ($earliest !== null && $from < $earliest) {
            return 'Na tento čas už online rezervovat nelze. Vyberte prosím pozdější čas nebo nám zavolejte.';
        }

        return null;
    }
}
