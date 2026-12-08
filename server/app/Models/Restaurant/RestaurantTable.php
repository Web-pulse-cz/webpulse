<?php

namespace App\Models\Restaurant;

use App\Traits\Siteable;
use Illuminate\Database\Eloquent\Model;

class RestaurantTable extends Model
{
    use Siteable;

    protected $table = 'restaurant_tables';

    protected $fillable = [
        'number', 'name', 'seats', 'location',
        'description', 'status', 'position',
    ];

    public function sites()
    {
        return $this->morphToMany('App\Models\Site\Site', 'siteable');
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'table_id', 'id');
    }

    public function upcomingReservations()
    {
        return $this->hasMany(Reservation::class, 'table_id', 'id')
            ->where('date', '>=', now()->toDateString())
            ->whereNotIn('status', ['cancelled', 'no_show', 'completed'])
            ->orderBy('date')->orderBy('time_from');
    }

    public function todayReservations()
    {
        return $this->hasMany(Reservation::class, 'table_id', 'id')
            ->where('date', now()->toDateString())
            ->orderBy('time_from');
    }

    /**
     * Stav stolu podle aktuálního času (počítá se při každém čtení, nezastarává).
     * Ruční stav „maintenance“ má přednost.
     */
    public function getLiveStatusAttribute(): string
    {
        if ($this->status === 'maintenance') {
            return 'maintenance';
        }

        $now = now();
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');
        $soonTime = $now->copy()->addMinutes(30)->format('H:i:s');

        $base = Reservation::query()
            ->where('date', $today)
            ->where(function ($q) {
                $q->where('table_id', $this->id)
                    ->orWhereHas('extraTables', fn ($t) => $t->where('restaurant_tables.id', $this->id));
            });

        if ((clone $base)->where('status', 'seated')->exists()) {
            return 'occupied';
        }

        $reservedNow = (clone $base)
            ->whereIn('status', ['pending', 'confirmed'])
            ->where(function ($q) use ($currentTime, $soonTime) {
                // probíhá právě teď, nebo začíná do 30 minut
                $q->where(function ($q) use ($currentTime) {
                    $q->where('time_from', '<=', $currentTime)
                        ->where(function ($q) use ($currentTime) {
                            $q->whereNull('time_to')->orWhere('time_to', '>', $currentTime);
                        });
                })->orWhere(function ($q) use ($currentTime, $soonTime) {
                    $q->where('time_from', '>', $currentTime)->where('time_from', '<=', $soonTime);
                });
            })
            ->exists();

        if ($reservedNow) {
            return 'reserved';
        }

        $siteIds = $this->sites()->pluck('sites.id');
        $blocked = TableBlock::query()
            ->where('date', $today)
            ->where(function ($q) use ($siteIds) {
                $q->where('table_id', $this->id)
                    ->orWhere(fn ($q) => $q->whereNull('table_id')->whereIn('site_id', $siteIds));
            })
            ->where(function ($q) use ($currentTime) {
                $q->whereNull('time_from')
                    ->orWhere(fn ($q) => $q->where('time_from', '<=', $currentTime)->where('time_to', '>', $currentTime));
            })
            ->exists();

        return $blocked ? 'blocked' : 'available';
    }

    /**
     * Auto-update status based on current reservations.
     */
    public function refreshStatus(): void
    {
        if ($this->status === 'maintenance') {
            return;
        }

        $now = now();
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');
        $soonTime = $now->copy()->addMinutes(30)->format('H:i:s');

        // Check for seated reservation (guest is at the table right now)
        $seatedReservation = Reservation::where('table_id', $this->id)
            ->where('date', $today)
            ->where('status', 'seated')
            ->first();

        if ($seatedReservation) {
            $this->status = 'occupied';
            $this->saveQuietly();

            return;
        }

        // Check for confirmed reservation happening right now
        $currentConfirmed = Reservation::where('table_id', $this->id)
            ->where('date', $today)
            ->where('time_from', '<=', $currentTime)
            ->where(function ($q) use ($currentTime) {
                $q->whereNull('time_to')
                    ->orWhere('time_to', '>=', $currentTime);
            })
            ->where('status', 'confirmed')
            ->first();

        if ($currentConfirmed) {
            $this->status = 'reserved';
            $this->saveQuietly();

            return;
        }

        // Check for upcoming reservation in the next 30 minutes
        $upcomingSoon = Reservation::where('table_id', $this->id)
            ->where('date', $today)
            ->where('time_from', '>', $currentTime)
            ->where('time_from', '<=', $soonTime)
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();

        $this->status = $upcomingSoon ? 'reserved' : 'available';
        $this->saveQuietly();
    }
}
