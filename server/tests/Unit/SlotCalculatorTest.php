<?php

namespace Tests\Unit;

use App\Services\Restaurant\SlotCalculator as C;
use PHPUnit\Framework\TestCase;

class SlotCalculatorTest extends TestCase
{
    private array $tables = [
        ['id' => 1, 'seats' => 2, 'position' => 1, 'location' => 'sál'],
        ['id' => 2, 'seats' => 4, 'position' => 2, 'location' => 'sál'],
        ['id' => 3, 'seats' => 4, 'position' => 3, 'location' => 'sál'],
        ['id' => 4, 'seats' => 6, 'position' => 4, 'location' => 'terasa'],
    ];

    public function test_minutes_round_trip(): void
    {
        $this->assertSame(1110, C::toMinutes('18:30'));
        $this->assertSame(1110, C::toMinutes('18:30:00'));
        $this->assertSame('18:30', C::fromMinutes(1110));
        $this->assertNull(C::toMinutes(null));
    }

    public function test_overlap_detects_partial_overlap_not_touching(): void
    {
        // 18:00–20:00 vs 18:30–20:30 se překrývá (původní kód to nepoznal)
        $this->assertTrue(C::overlaps(1080, 1200, 1110, 1230));
        // 18:00–20:00 vs 20:00–22:00 na sebe jen navazuje
        $this->assertFalse(C::overlaps(1080, 1200, 1200, 1320));
    }

    public function test_slot_times_respect_last_booking_offset(): void
    {
        $times = C::slotTimes(C::toMinutes('11:00'), C::toMinutes('14:00'), 30, 60);
        $this->assertSame(['11:00', '11:30', '12:00', '12:30', '13:00'], array_map([C::class, 'fromMinutes'], $times));
    }

    public function test_pick_smallest_fitting_table(): void
    {
        $this->assertSame(['table_id' => 1, 'extra' => []], C::pickTables($this->tables, 2, []));
        $this->assertSame(['table_id' => 2, 'extra' => []], C::pickTables($this->tables, 3, []));
        $this->assertSame(['table_id' => 3, 'extra' => []], C::pickTables($this->tables, 4, [2]));
    }

    public function test_combines_two_tables_in_same_location(): void
    {
        // 8 osob: žádný stůl nestačí, spojí se 2 + 3 (oba v sále, 4 + 4)
        $pick = C::pickTables($this->tables, 8, []);
        $this->assertSame(2, $pick['table_id']);
        $this->assertSame([3], $pick['extra']);
        // Terasa (6) se se sálem nespojuje
        $this->assertNull(C::pickTables($this->tables, 11, []));
    }

    public function test_busy_tables_include_whole_restaurant_block(): void
    {
        $busy = [
            ['tables' => [2], 'from' => 1080, 'to' => 1200],
            ['tables' => null, 'from' => 1320, 'to' => 1440],
        ];
        $all = [1, 2, 3, 4];
        $this->assertSame([2], C::busyTableIds($busy, 1110, 1230, $all));
        $this->assertSame([1, 2, 3, 4], C::busyTableIds($busy, 1300, 1400, $all));
    }

    public function test_available_slots_with_capacity_and_notice(): void
    {
        $times = [1080, 1110, 1140];
        $busy = [['tables' => [1, 2, 3, 4], 'from' => 1110, 'to' => 1230]];
        $slots = C::availableSlots($times, 120, 2, $this->tables, $busy, [], null, null);
        // 18:00 koliduje s obsazením od 18:30 (rezervace trvá 2 h), 18:30 i 19:00 také
        $this->assertSame([false, false, false], array_column($slots, 'available'));

        $slots = C::availableSlots($times, 60, 2, $this->tables, [], [], null, 1100);
        $this->assertSame([false, true, true], array_column($slots, 'available'));

        $reservations = [['from' => 1080, 'to' => 1200, 'guests' => 18]];
        $slots = C::availableSlots($times, 60, 4, $this->tables, [], $reservations, 20, null);
        $this->assertSame([false, false, false], array_column($slots, 'available'));
        $slots = C::availableSlots($times, 60, 2, $this->tables, [], $reservations, 20, null);
        $this->assertSame([true, true, true], array_column($slots, 'available'));
    }
}
