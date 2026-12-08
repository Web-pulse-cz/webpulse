<?php

namespace App\Services\Restaurant;

use App\Models\Restaurant\Reservation;
use App\Models\Restaurant\ReservationSetting;
use App\Models\Site\Site;
use App\Services\EmailService;

/**
 * E-maily k rezervacím: restauraci (nová / zrušená) a hostovi (přijato, potvrzeno, připomínka, zrušeno).
 * E-maily jdou přes frontu EmailService (odesílá je příkaz email:send-queue).
 */
class ReservationNotifier
{
    public function __construct(protected EmailService $emailService) {}

    public function restaurant(Reservation $reservation, string $type): void
    {
        $site = $this->site($reservation);
        $settings = ReservationSetting::forSite($site?->id ?? 0);
        $to = $settings->notify_email ?: $site?->contact_email ?: config('mail.fallback_to');
        if (! $to) {
            return;
        }

        $subject = $type === 'cancelled'
            ? 'Zrušená rezervace: '.$this->short($reservation)
            : 'Nová rezervace: '.$this->short($reservation);

        $this->emailService->buildEmail(
            'reservationRestaurant',
            $to,
            $subject,
            data: [
                'reservation' => $reservation,
                'site' => $site,
                'type' => $type,
                'tables' => $this->tables($reservation),
            ],
        );
    }

    /** @param  string  $type  received|confirmed|reminder|cancelled */
    public function guest(Reservation $reservation, string $type): bool
    {
        if (! $reservation->guest_email) {
            return false;
        }

        $site = $this->site($reservation);
        $name = $site?->name ?: 'naše restaurace';
        $subject = match ($type) {
            'received' => 'Rezervace přijata – '.$name,
            'confirmed' => 'Rezervace potvrzena – '.$name,
            'reminder' => 'Připomínka rezervace – '.$name,
            'cancelled' => 'Rezervace zrušena – '.$name,
            default => 'Vaše rezervace – '.$name,
        };

        $this->emailService->buildEmail(
            'reservationGuest',
            $reservation->guest_email,
            $subject,
            data: [
                'reservation' => $reservation,
                'type' => $type,
                'restaurantName' => $name,
                'restaurantPhone' => $site?->contact_phone,
                'cancelUrl' => $this->cancelUrl($reservation, $site),
            ],
        );

        return true;
    }

    public function cancelUrl(Reservation $reservation, ?Site $site = null): ?string
    {
        $site ??= $this->site($reservation);
        if (! $site?->url || ! $reservation->cancel_token) {
            return null;
        }
        $url = $site->url;
        if (! str_starts_with($url, 'http')) {
            $url = ($site->is_secure ? 'https://' : 'http://').$url;
        }

        return rtrim($url, '/').'/rezervace/zrusit/'.$reservation->cancel_token;
    }

    protected function site(Reservation $reservation): ?Site
    {
        return $reservation->sites()->first();
    }

    protected function short(Reservation $reservation): string
    {
        return sprintf(
            '%s, %s v %s, %d os.',
            $reservation->guest_full_name,
            $reservation->date->format('j. n.'),
            substr((string) $reservation->time_from, 0, 5),
            $reservation->guests_count,
        );
    }

    protected function tables(Reservation $reservation): string
    {
        $reservation->loadMissing(['restaurantTable', 'extraTables']);
        $numbers = collect([$reservation->restaurantTable?->number])
            ->merge($reservation->extraTables->pluck('number'))
            ->filter()
            ->all();

        return $numbers ? implode(' + ', $numbers) : '—';
    }
}
