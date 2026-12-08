<?php

namespace App\Http\Controllers\Client\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Resources\Client\Restaurant\ReservationResource;
use App\Models\Restaurant\Reservation;
use App\Models\Restaurant\RestaurantTable;
use App\Services\Restaurant\ReservationAvailability;
use App\Services\Restaurant\ReservationNotifier;
use App\Services\Restaurant\SlotCalculator;
use App\Traits\Siteable;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;

class ReservationController extends Controller
{
    use Siteable;

    public function __construct(protected ReservationNotifier $notifier) {}

    /** Veřejné nastavení pro rezervační formulář na webu. */
    public function settings(Request $request, ?string $lang = null): JsonResponse
    {
        $this->handleLanguage($lang);
        $siteId = $this->handleSite($request->header('X-Site-Hash'));
        $availability = ReservationAvailability::forSite($siteId);
        $s = $availability->settings;

        // Zavřené dny v nejbližším horizontu, ať je kalendář může rovnou vyšedit
        $closedDates = [];
        $day = now()->startOfDay();
        for ($i = 0; $i <= $s->booking_horizon_days; $i++) {
            if (! $availability->window($day)) {
                $closedDates[] = $day->toDateString();
            }
            $day = $day->copy()->addDay();
        }

        return Response::json([
            'online_enabled' => $s->online_enabled && count($availability->tables()) > 0,
            'max_party_size' => $s->max_party_size,
            'booking_horizon_days' => $s->booking_horizon_days,
            'slot_interval_minutes' => $s->slot_interval_minutes,
            'closed_dates' => $closedDates,
        ]);
    }

    /** Volné časy pro datum a počet osob. */
    public function availability(Request $request, ?string $lang = null): JsonResponse
    {
        $this->handleLanguage($lang);
        $siteId = $this->handleSite($request->header('X-Site-Hash'));

        $validator = Validator::make($request->all(), [
            'date' => 'required|date|after_or_equal:today',
            'guests' => 'required|integer|min:1|max:100',
        ]);
        if ($validator->fails()) {
            return Response::json(['errors' => $validator->errors()], 422);
        }

        $availability = ReservationAvailability::forSite($siteId);
        $guests = (int) $request->get('guests');
        $date = Carbon::parse($request->get('date'))->startOfDay();

        if ($guests > $availability->settings->max_party_size) {
            return Response::json([
                'date' => $date->toDateString(),
                'closed' => false,
                'slots' => [],
                'message' => "Online lze rezervovat nejvýše pro {$availability->settings->max_party_size} osob. Pro větší skupinu nám prosím zavolejte.",
            ]);
        }

        $result = $availability->slots($date, $guests, public: true);

        return Response::json(array_merge(['date' => $date->toDateString()], $result));
    }

    public function store(Request $request, ?string $lang = null): JsonResponse
    {
        $this->handleLanguage($lang);
        $siteId = $this->handleSite($request->header('X-Site-Hash'));

        // Past na roboty: skryté pole, které člověk nevyplní
        if ($request->filled('website')) {
            return Response::json(['message' => 'OK'], 201);
        }

        $validator = Validator::make($request->all(), [
            'date' => 'required|date|after_or_equal:today',
            'time_from' => 'required|date_format:H:i',
            'guest_first_name' => 'required|string|max:255',
            'guest_last_name' => 'nullable|string|max:255',
            'guest_phone_prefix' => 'nullable|string|max:10',
            'guest_phone' => 'required|string|min:6|max:50',
            'guest_email' => 'nullable|email|max:255',
            'guests_count' => 'required|integer|min:1|max:100',
            'note' => 'nullable|string|max:2000',
        ], [
            'guest_phone.required' => 'Vyplňte prosím telefon, ať vás můžeme kontaktovat.',
        ]);

        if ($validator->fails()) {
            return Response::json(['errors' => $validator->errors()], 422);
        }

        $availability = ReservationAvailability::forSite($siteId);
        $date = Carbon::parse($request->get('date'))->startOfDay();
        $from = SlotCalculator::toMinutes($request->get('time_from'));
        $guests = (int) $request->get('guests_count');

        if ($error = $availability->validatePublic($date, $from, $guests)) {
            return Response::json(['message' => $error], 422);
        }

        DB::beginTransaction();
        try {
            // Zamkneme stoly webu, ať dvě současné rezervace nedostanou stejný stůl
            RestaurantTable::query()
                ->whereRelation('sites', 'site_id', $siteId)
                ->lockForUpdate()
                ->get();

            $duration = $availability->settings->default_duration_minutes;
            $slot = collect($availability->slots($date, $guests, public: false)['slots'])
                ->firstWhere('time', SlotCalculator::fromMinutes($from));

            if (! $slot || ! $slot['available'] || ! $slot['table_id']) {
                DB::rollBack();

                return Response::json([
                    'message' => 'Tento čas se mezitím obsadil. Vyberte prosím jiný.',
                ], 409);
            }

            $reservation = new Reservation;
            $reservation->fill($request->only([
                'guest_first_name',
                'guest_last_name',
                'guest_phone_prefix',
                'guest_phone',
                'guest_email',
                'guests_count',
                'note',
            ]));
            $reservation->guest_phone_prefix = $request->get('guest_phone_prefix') ?: '+420';
            $reservation->date = $date->toDateString();
            $reservation->time_from = SlotCalculator::fromMinutes($from);
            $reservation->time_to = SlotCalculator::fromMinutes(min($from + $duration, 24 * 60 - 1));
            $reservation->table_id = $slot['table_id'];
            $reservation->status = $availability->settings->auto_confirm ? 'confirmed' : 'pending';
            $reservation->source = 'web';
            $reservation->save();
            $reservation->extraTables()->sync($slot['extra']);
            $this->saveSites($reservation, [$siteId]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Client reservation error: '.$e->getMessage());

            return Response::json(['message' => 'Rezervaci se nepodařilo uložit. Zkuste to prosím znovu.'], 500);
        }

        $this->notifier->restaurant($reservation, 'new');
        if ($availability->settings->send_guest_confirmation) {
            $this->notifier->guest($reservation, $reservation->status === 'confirmed' ? 'confirmed' : 'received');
        }

        return Response::json(ReservationResource::make($reservation), 201);
    }

    /** Detail rezervace podle tokenu z e-mailu (stránka „Zrušit rezervaci“). */
    public function showByToken(Request $request, string $token, ?string $lang = null): JsonResponse
    {
        $this->handleLanguage($lang);
        $siteId = $this->handleSite($request->header('X-Site-Hash'));
        $reservation = $this->findByToken($siteId, $token);

        return Response::json(ReservationResource::make($reservation));
    }

    public function cancel(Request $request, string $token, ?string $lang = null): JsonResponse
    {
        $this->handleLanguage($lang);
        $siteId = $this->handleSite($request->header('X-Site-Hash'));
        $reservation = $this->findByToken($siteId, $token);

        if (! in_array($reservation->status, ['pending', 'confirmed'], true) || $reservation->startsAt()->isPast()) {
            return Response::json(['message' => 'Tuto rezervaci už nelze zrušit online. Zavolejte nám prosím.'], 422);
        }

        $reservation->status = 'cancelled';
        $reservation->save();

        $this->notifier->restaurant($reservation, 'cancelled');
        $this->notifier->guest($reservation, 'cancelled');

        return Response::json(ReservationResource::make($reservation));
    }

    protected function findByToken(int $siteId, string $token): Reservation
    {
        $reservation = Reservation::query()
            ->whereRelation('sites', 'site_id', $siteId)
            ->where('cancel_token', $token)
            ->first();

        abort_if(! $reservation || strlen($token) < 20, 404);

        return $reservation;
    }
}
