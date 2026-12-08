<?php

namespace App\Models\Restaurant;

use App\Models\Site\Site;
use Illuminate\Database\Eloquent\Model;

class ReservationSetting extends Model
{
    protected $table = 'restaurant_reservation_settings';

    protected $fillable = [
        'site_id', 'opening_hours',
        'slot_interval_minutes', 'default_duration_minutes', 'last_booking_offset_minutes',
        'min_notice_minutes', 'booking_horizon_days', 'max_party_size', 'max_guests_per_slot',
        'online_enabled', 'auto_confirm', 'notify_email', 'send_guest_confirmation',
        'reminder_enabled', 'reminder_hours_before',
    ];

    protected $casts = [
        'opening_hours' => 'array',
        'slot_interval_minutes' => 'integer',
        'default_duration_minutes' => 'integer',
        'last_booking_offset_minutes' => 'integer',
        'min_notice_minutes' => 'integer',
        'booking_horizon_days' => 'integer',
        'max_party_size' => 'integer',
        'max_guests_per_slot' => 'integer',
        'online_enabled' => 'boolean',
        'auto_confirm' => 'boolean',
        'send_guest_confirmation' => 'boolean',
        'reminder_enabled' => 'boolean',
        'reminder_hours_before' => 'integer',
    ];

    /** Výchozí hodnoty pro web, který si nastavení ještě neuložil. */
    public const DEFAULTS = [
        'slot_interval_minutes' => 30,
        'default_duration_minutes' => 120,
        'last_booking_offset_minutes' => 60,
        'min_notice_minutes' => 60,
        'booking_horizon_days' => 60,
        'max_party_size' => 8,
        'max_guests_per_slot' => null,
        'online_enabled' => true,
        'auto_confirm' => false,
        'notify_email' => null,
        'send_guest_confirmation' => true,
        'reminder_enabled' => true,
        'reminder_hours_before' => 24,
    ];

    public static function defaultOpeningHours(): array
    {
        $hours = [];
        for ($day = 1; $day <= 7; $day++) {
            $hours[] = ['day' => $day, 'closed' => false, 'open' => '11:00', 'close' => '22:00'];
        }

        return $hours;
    }

    /** Vrátí uložené nastavení webu, nebo neuloženou instanci s výchozími hodnotami. */
    public static function forSite(int $siteId): self
    {
        $setting = static::with('exceptions')->where('site_id', $siteId)->first();
        if ($setting) {
            return $setting;
        }

        $setting = new static(array_merge(self::DEFAULTS, [
            'site_id' => $siteId,
            'opening_hours' => self::defaultOpeningHours(),
        ]));
        $setting->setRelation('exceptions', collect());

        return $setting;
    }

    public function site()
    {
        return $this->belongsTo(Site::class, 'site_id', 'id');
    }

    public function exceptions()
    {
        return $this->hasMany(ReservationException::class, 'setting_id', 'id')->orderBy('date');
    }

    /** Den v týdnu 1 (Po) – 7 (Ne). */
    public function hoursForWeekday(int $isoWeekday): ?array
    {
        foreach ($this->opening_hours ?? self::defaultOpeningHours() as $row) {
            if ((int) ($row['day'] ?? 0) === $isoWeekday) {
                return $row;
            }
        }

        return null;
    }
}
