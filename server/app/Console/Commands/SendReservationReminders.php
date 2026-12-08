<?php

namespace App\Console\Commands;

use App\Models\Restaurant\Reservation;
use App\Models\Restaurant\ReservationSetting;
use App\Services\Restaurant\ReservationNotifier;
use Illuminate\Console\Command;

/**
 * Pošle hostům připomínku rezervace (výchozí 24 h předem).
 * Spouští se každých 15 minut, každá rezervace dostane připomínku jen jednou.
 */
class SendReservationReminders extends Command
{
    protected $signature = 'reservations:send-reminders';

    protected $description = 'Odešle hostům e-mailové připomínky blížících se rezervací';

    public function handle(ReservationNotifier $notifier): int
    {
        $now = now();
        $sent = 0;

        $candidates = Reservation::query()
            ->with('sites')
            ->whereIn('status', ['confirmed', 'pending'])
            ->whereNull('reminder_sent_at')
            ->whereNotNull('guest_email')
            ->whereBetween('date', [$now->toDateString(), $now->copy()->addDays(8)->toDateString()])
            ->get();

        $settingsBySite = [];
        foreach ($candidates as $reservation) {
            $siteId = $reservation->sites->first()?->id;
            if (! $siteId) {
                continue;
            }
            $settings = $settingsBySite[$siteId] ??= ReservationSetting::forSite($siteId);
            if (! $settings->reminder_enabled) {
                continue;
            }

            $startsAt = $reservation->startsAt();
            // Připomínáme jen budoucí rezervace v okně N hodin předem
            if ($startsAt->lte($now) || $startsAt->gt($now->copy()->addHours($settings->reminder_hours_before))) {
                continue;
            }
            // Rezervace vytvořená až uvnitř okna (např. 2 h předem) připomínku nepotřebuje
            if ($reservation->created_at && $reservation->created_at->diffInMinutes($startsAt) < 180) {
                $reservation->forceFill(['reminder_sent_at' => $now])->saveQuietly();

                continue;
            }

            if ($notifier->guest($reservation, 'reminder')) {
                $sent++;
            }
            $reservation->forceFill(['reminder_sent_at' => $now])->saveQuietly();
        }

        $this->info("Odesláno připomínek: {$sent}");

        return self::SUCCESS;
    }
}
