<?php

namespace App\Models\Restaurant;

use App\Models\Customer\Customer;
use App\Traits\Siteable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Reservation extends Model
{
    use Siteable;

    protected $table = 'reservations';

    protected $fillable = [
        'table_id', 'date', 'time_from', 'time_to',
        'guest_first_name', 'guest_last_name',
        'guest_phone_prefix', 'guest_phone', 'guest_email',
        'guests_count', 'customer_id',
        'status', 'source', 'note',
    ];

    protected $casts = [
        'date' => 'date',
        'reminder_sent_at' => 'datetime',
    ];

    /** Stavy, které stůl neblokují. */
    public const INACTIVE_STATUSES = ['cancelled', 'no_show', 'completed'];

    protected static function booted(): void
    {
        // Token pro zrušení rezervace hostem přes odkaz v e-mailu
        static::creating(function (Reservation $reservation) {
            if (! $reservation->cancel_token) {
                $reservation->cancel_token = Str::random(48);
            }
        });

        // Auto-match customer on save
        static::saving(function (Reservation $reservation) {
            if (! $reservation->customer_id) {
                $reservation->customer_id = static::matchCustomer($reservation);
            }
        });

        // Refresh table status after reservation changes
        static::saved(function (Reservation $reservation) {
            $reservation->restaurantTable?->refreshStatus();
        });

        static::deleted(function (Reservation $reservation) {
            $reservation->restaurantTable?->refreshStatus();
        });
    }

    public function sites()
    {
        return $this->morphToMany('App\Models\Site\Site', 'siteable');
    }

    public function restaurantTable()
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id', 'id');
    }

    /** Další stoly spojené s rezervací (větší skupiny). */
    public function extraTables()
    {
        return $this->belongsToMany(RestaurantTable::class, 'reservation_extra_tables', 'reservation_id', 'table_id');
    }

    /** Všechny stoly rezervace (hlavní + spojené). */
    public function allTableIds(): array
    {
        $ids = [(int) $this->table_id];
        if ($this->relationLoaded('extraTables')) {
            $ids = array_merge($ids, $this->extraTables->pluck('id')->map(fn ($id) => (int) $id)->all());
        } elseif ($this->exists) {
            $ids = array_merge($ids, $this->extraTables()->pluck('restaurant_tables.id')->map(fn ($id) => (int) $id)->all());
        }

        return array_values(array_unique($ids));
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->date->format('Y-m-d').' '.substr((string) $this->time_from, 0, 5));
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    public function getGuestFullNameAttribute(): string
    {
        return trim($this->guest_first_name.' '.($this->guest_last_name ?? ''));
    }

    public function getIsRegisteredCustomerAttribute(): bool
    {
        return $this->customer_id !== null;
    }

    /**
     * Try to match reservation guest to an existing customer by name + phone.
     */
    protected static function matchCustomer(Reservation $reservation): ?int
    {
        if (! $reservation->guest_first_name || ! $reservation->guest_last_name) {
            return null;
        }

        $query = Customer::where('first_name', $reservation->guest_first_name)
            ->where('last_name', $reservation->guest_last_name);

        if ($reservation->guest_phone) {
            $query->where('phone', $reservation->guest_phone);
        }

        return $query->first()?->id;
    }
}
