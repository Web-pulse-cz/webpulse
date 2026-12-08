<?php

namespace App\Http\Controllers\Admin\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\Restaurant\ReservationResource;
use App\Models\Customer\Customer;
use App\Models\Restaurant\Reservation;
use App\Models\Restaurant\RestaurantTable;
use App\Services\Restaurant\ReservationAvailability;
use App\Services\Restaurant\ReservationNotifier;
use App\Services\Restaurant\SlotCalculator;
use App\Traits\Siteable;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;

class ReservationController extends Controller
{
    use Siteable;

    public function __construct(protected ReservationNotifier $notifier) {}

    public function index(Request $request): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));

        $query = Reservation::with(['restaurantTable', 'extraTables', 'customer'])
            ->whereRelation('sites', 'site_id', $siteId);

        if ($request->filled('table_id')) {
            $query->where('table_id', $request->get('table_id'));
        }

        if ($request->filled('date')) {
            $query->where('date', $request->get('date'));
        }

        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->get('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->get('date_to'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('guest_first_name', 'like', '%'.$search.'%')
                    ->orWhere('guest_last_name', 'like', '%'.$search.'%')
                    ->orWhere('guest_phone', 'like', '%'.$search.'%')
                    ->orWhere('guest_email', 'like', '%'.$search.'%');
            });
        }

        $allowedOrder = ['id', 'date', 'time_from', 'guests_count', 'status', 'source', 'created_at'];
        if ($request->has('orderWay') && in_array($request->get('orderBy'), $allowedOrder, true)) {
            $way = strtolower((string) $request->get('orderWay')) === 'asc' ? 'asc' : 'desc';
            $query->orderBy($request->get('orderBy'), $way);
            if ($request->get('orderBy') === 'date') {
                $query->orderBy('time_from', $way);
            }
        } else {
            $query->orderBy('date', 'desc')->orderBy('time_from', 'desc');
        }

        if ($request->has('paginate')) {
            $reservations = $query->paginate($request->get('paginate'));

            return Response::json([
                'data' => ReservationResource::collection($reservations->items()),
                'total' => $reservations->total(),
                'perPage' => $reservations->perPage(),
                'currentPage' => $reservations->currentPage(),
                'lastPage' => $reservations->lastPage(),
            ]);
        }

        return Response::json(ReservationResource::collection($query->get()));
    }

    /**
     * Den v restauraci: otevírací doba, stoly s rezervacemi a blokacemi (časová osa „Dnes“).
     */
    public function day(Request $request): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));
        $date = Carbon::parse($request->get('date', now()->toDateString()))->startOfDay();
        $availability = ReservationAvailability::forSite($siteId);
        $window = $availability->window($date);

        $reservations = Reservation::with(['restaurantTable', 'extraTables', 'customer'])
            ->whereRelation('sites', 'site_id', $siteId)
            ->where('date', $date->toDateString())
            ->orderBy('time_from')
            ->get();

        $blocks = $availability->blocksFor($date);

        $tables = RestaurantTable::query()
            ->whereRelation('sites', 'site_id', $siteId)
            ->orderBy('position')
            ->get()
            ->map(fn (RestaurantTable $t) => [
                'id' => $t->id,
                'number' => $t->number,
                'name' => $t->name,
                'seats' => $t->seats,
                'location' => $t->location,
                'status' => $t->status,
                'live_status' => $date->isToday() ? $t->live_status : null,
            ]);

        $active = $reservations->whereNotIn('status', ['cancelled', 'no_show']);

        return Response::json([
            'date' => $date->toDateString(),
            'is_today' => $date->isToday(),
            'closed' => $window === null,
            'open' => $window ? SlotCalculator::fromMinutes($window['open']) : null,
            'close' => $window ? SlotCalculator::fromMinutes($window['close']) : null,
            'note' => $window['note'] ?? null,
            'default_duration_minutes' => $availability->settings->default_duration_minutes,
            'tables' => $tables,
            'reservations' => ReservationResource::collection($reservations),
            'blocks' => $blocks->map(fn ($b) => [
                'id' => $b->id,
                'table_id' => $b->table_id,
                'time_from' => $b->time_from ? substr($b->time_from, 0, 5) : null,
                'time_to' => $b->time_to ? substr($b->time_to, 0, 5) : null,
                'reason' => $b->reason,
            ])->values(),
            'summary' => [
                'reservations' => $active->count(),
                'guests' => (int) $active->sum('guests_count'),
                'pending' => $reservations->where('status', 'pending')->count(),
                'seated' => $reservations->where('status', 'seated')->count(),
                'no_show' => $reservations->where('status', 'no_show')->count(),
            ],
        ]);
    }

    /**
     * Návrh stolu pro rychlé přidání a kontrola kolizí ve formuláři.
     */
    public function suggest(Request $request): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));
        $validator = Validator::make($request->all(), [
            'date' => 'required|date',
            'time_from' => 'required|date_format:H:i',
            'time_to' => 'nullable|date_format:H:i',
            'guests' => 'required|integer|min:1',
            'table_ids' => 'nullable|array',
            'exclude_id' => 'nullable|integer',
        ]);
        if ($validator->fails()) {
            return Response::json($validator->errors(), 400);
        }

        $availability = ReservationAvailability::forSite($siteId);
        $date = Carbon::parse($request->get('date'))->startOfDay();
        [$from, $to] = $this->interval($availability, $request->get('time_from'), $request->get('time_to'));
        $guests = (int) $request->get('guests');
        $excludeId = $request->get('exclude_id') ? (int) $request->get('exclude_id') : null;

        $pick = $availability->assign($date, $from, $to, $guests, $excludeId);
        $occupancy = $availability->occupancy($date, $excludeId);
        $busy = SlotCalculator::busyTableIds($occupancy['busy'], $from, $to, $availability->tableIds());

        $tableIds = array_filter(array_map('intval', (array) $request->get('table_ids', [])));
        $window = $availability->window($date);

        return Response::json([
            'time_to' => SlotCalculator::fromMinutes($to),
            'suggestion' => $pick ? [
                'table_id' => $pick['table_id'],
                'extra_table_ids' => $pick['extra'],
                'label' => $availability->tableLabels(array_merge([$pick['table_id']], $pick['extra'])),
            ] : null,
            'free_table_ids' => array_values(array_diff($availability->tableIds(), $busy)),
            'conflicts' => $tableIds ? $availability->conflicts($date, $from, $to, $tableIds, $excludeId) : [],
            'seats' => $tableIds ? $availability->seatsOf($tableIds) : null,
            'outside_opening_hours' => ! $window || $from < $window['open'] || $from >= $window['close'],
        ]);
    }

    public function store(Request $request, ?int $id = null): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));

        if ($id) {
            $reservation = Reservation::whereRelation('sites', 'site_id', $siteId)->find($id);
            if (! $reservation) {
                App::abort(404);
            }
        } else {
            $reservation = new Reservation;
        }

        $validator = Validator::make($request->all(), [
            'table_id' => 'required|integer|exists:restaurant_tables,id',
            'extra_table_ids' => 'nullable|array',
            'extra_table_ids.*' => 'integer|exists:restaurant_tables,id',
            'date' => 'required|date',
            'time_from' => 'required|date_format:H:i',
            'time_to' => 'nullable|date_format:H:i',
            'guest_first_name' => 'required|string|max:255',
            'guest_last_name' => 'nullable|string|max:255',
            'guest_email' => 'nullable|email|max:255',
            'guests_count' => 'required|integer|min:1',
            'status' => 'nullable|in:pending,confirmed,seated,completed,cancelled,no_show',
            'source' => 'nullable|in:manual,web,phone,email,walk_in',
            'force' => 'nullable|boolean',
            'notify_guest' => 'nullable|boolean',
        ], [
            'time_from.date_format' => 'Čas musí být ve formátu HH:MM.',
        ]);

        if ($validator->fails()) {
            return Response::json($validator->errors(), 400);
        }

        $tableIds = array_values(array_unique(array_merge(
            [(int) $request->get('table_id')],
            array_map('intval', (array) $request->get('extra_table_ids', [])),
        )));

        $tablesOnSite = RestaurantTable::whereRelation('sites', 'site_id', $siteId)
            ->whereIn('id', $tableIds)
            ->count();
        if ($tablesOnSite !== count($tableIds)) {
            return Response::json(['message' => 'Stůl nepatří k tomuto webu.'], 404);
        }

        $availability = ReservationAvailability::forSite($siteId);
        $date = Carbon::parse($request->get('date'))->startOfDay();
        [$from, $to] = $this->interval($availability, $request->get('time_from'), $request->get('time_to'));
        $status = $request->get('status', $reservation->status ?? 'pending');

        // Kolize a kapacita: varujeme, ale obsluha může vědomě uložit (force)
        if (! $request->boolean('force') && ! in_array($status, Reservation::INACTIVE_STATUSES, true)) {
            $warnings = [];
            $conflicts = $availability->conflicts($date, $from, $to, $tableIds, $reservation->id);
            foreach ($conflicts as $conflict) {
                $warnings[] = $conflict['label'];
            }
            $seats = $availability->seatsOf($tableIds);
            if ($seats > 0 && (int) $request->get('guests_count') > $seats) {
                $warnings[] = sprintf('Stůl má jen %d míst, hostů je %d.', $seats, (int) $request->get('guests_count'));
            }
            if ($warnings) {
                return Response::json([
                    'message' => 'Rezervace koliduje s jinou rezervací nebo kapacitou stolu.',
                    'requires_confirmation' => true,
                    'warnings' => $warnings,
                ], 409);
            }
        }

        $previousStatus = $reservation->status;
        $isNew = ! $reservation->exists;

        try {
            DB::beginTransaction();
            $reservation->fill($request->only([
                'guest_first_name', 'guest_last_name', 'guest_phone_prefix', 'guest_phone',
                'guest_email', 'guests_count', 'note',
            ]));
            $reservation->table_id = $tableIds[0];
            $reservation->date = $date->toDateString();
            $reservation->time_from = SlotCalculator::fromMinutes($from);
            $reservation->time_to = SlotCalculator::fromMinutes(min($to, 24 * 60 - 1));
            $reservation->status = $status;
            $reservation->source = $request->get('source', $reservation->source ?? 'manual');
            if ($request->filled('customer_id')) {
                $reservation->customer_id = (int) $request->get('customer_id');
            }
            $reservation->save();
            $reservation->extraTables()->sync(array_slice($tableIds, 1));
            $this->saveSites($reservation, [$siteId]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Reservation save error: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return Response::json(['message' => 'Chyba při ukládání rezervace.'], 500);
        }

        // Potvrzení hostovi (telefonická rezervace s e-mailem, nebo ruční potvrzení webové)
        if ($request->boolean('notify_guest')) {
            if ($isNew && in_array($status, ['pending', 'confirmed'], true)) {
                $this->notifier->guest($reservation, $status === 'confirmed' ? 'confirmed' : 'received');
            } elseif (! $isNew && $previousStatus !== $status && in_array($status, ['confirmed', 'cancelled'], true)) {
                $this->notifier->guest($reservation, $status);
            }
        }

        return Response::json(ReservationResource::make(
            $reservation->fresh(['restaurantTable', 'extraTables', 'customer'])
        ));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));

        $reservation = Reservation::with(['restaurantTable', 'extraTables', 'customer'])
            ->whereRelation('sites', 'site_id', $siteId)
            ->find($id);
        if (! $reservation) {
            App::abort(404);
        }

        return Response::json(ReservationResource::make($reservation));
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));

        $reservation = Reservation::whereRelation('sites', 'site_id', $siteId)->find($id);
        if (! $reservation) {
            App::abort(404);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,confirmed,seated,completed,cancelled,no_show',
            'notify_guest' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return Response::json($validator->errors(), 400);
        }

        $previous = $reservation->status;
        $reservation->status = $request->get('status');
        $reservation->save();

        // Host dostane e-mail při potvrzení nebo zrušení (pokud o to obsluha nestojí, pošle notify_guest=false)
        if ($request->boolean('notify_guest', true) && $previous !== $reservation->status
            && in_array($reservation->status, ['confirmed', 'cancelled'], true)
            && $reservation->startsAt()->isFuture()) {
            $this->notifier->guest($reservation, $reservation->status);
        }

        return Response::json(ReservationResource::make($reservation->fresh(['restaurantTable', 'extraTables', 'customer'])));
    }

    /**
     * Karta hosta: historie návštěv podle zákazníka nebo telefonu.
     */
    public function guest(Request $request): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));
        $phone = preg_replace('/\s+/', '', (string) $request->get('phone', ''));
        $customerId = $request->get('customer_id');
        $email = $request->get('email');

        if (! $phone && ! $customerId && ! $email) {
            return Response::json(['found' => false]);
        }

        $reservations = Reservation::query()
            ->whereRelation('sites', 'site_id', $siteId)
            ->when($request->get('exclude_id'), fn ($q, $id) => $q->where('id', '!=', $id))
            ->where(function ($q) use ($phone, $customerId, $email) {
                if ($customerId) {
                    $q->orWhere('customer_id', $customerId);
                }
                if ($phone && strlen($phone) >= 6) {
                    $q->orWhereRaw("REPLACE(guest_phone, ' ', '') = ?", [$phone]);
                }
                if ($email) {
                    $q->orWhere('guest_email', $email);
                }
            })
            ->orderBy('date', 'desc')
            ->get();

        if ($reservations->isEmpty()) {
            return Response::json(['found' => false]);
        }

        $past = $reservations->filter(fn ($r) => $r->date->lt(now()->startOfDay()) || in_array($r->status, ['completed', 'no_show'], true));
        $customer = $customerId ? Customer::find($customerId) : $reservations->firstWhere('customer_id', '!=', null)?->customer;
        $notes = $reservations->pluck('note')->filter()->unique()->take(5)->values();

        return Response::json([
            'found' => true,
            'total' => $reservations->count(),
            'visits' => $reservations->where('status', 'completed')->count(),
            'no_shows' => $reservations->where('status', 'no_show')->count(),
            'cancelled' => $reservations->where('status', 'cancelled')->count(),
            'last_visit' => $past->firstWhere('status', 'completed')?->date?->toDateString(),
            'upcoming' => $reservations->filter(fn ($r) => $r->date->gte(now()->startOfDay()) && in_array($r->status, ['pending', 'confirmed'], true))->count(),
            'notes' => $notes,
            'customer' => $customer ? [
                'id' => $customer->id,
                'name' => $customer->full_name,
                'note' => $customer->note,
            ] : null,
        ]);
    }

    /**
     * Statistiky rezervací za období.
     */
    public function stats(Request $request): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));
        $to = Carbon::parse($request->get('date_to', now()->toDateString()))->startOfDay();
        $from = Carbon::parse($request->get('date_from', $to->copy()->subDays(29)->toDateString()))->startOfDay();

        $reservations = Reservation::query()
            ->whereRelation('sites', 'site_id', $siteId)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get();

        $byDay = [];
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $byDay[$d->toDateString()] = ['date' => $d->toDateString(), 'reservations' => 0, 'guests' => 0];
        }
        $byHour = [];
        $byWeekday = array_fill(1, 7, 0);
        foreach ($reservations as $r) {
            if (in_array($r->status, ['cancelled'], true)) {
                continue;
            }
            $key = $r->date->toDateString();
            if (isset($byDay[$key])) {
                $byDay[$key]['reservations']++;
                $byDay[$key]['guests'] += (int) $r->guests_count;
            }
            $hour = (int) substr((string) $r->time_from, 0, 2);
            $byHour[$hour] = ($byHour[$hour] ?? 0) + 1;
            $byWeekday[$r->date->isoWeekday()]++;
        }
        ksort($byHour);

        $finished = $reservations->whereIn('status', ['completed', 'no_show', 'seated']);
        $noShows = $reservations->where('status', 'no_show')->count();
        $active = $reservations->where('status', '!=', 'cancelled');

        return Response::json([
            'date_from' => $from->toDateString(),
            'date_to' => $to->toDateString(),
            'total' => $reservations->count(),
            'guests' => (int) $active->sum('guests_count'),
            'avg_party_size' => $active->count() ? round($active->avg('guests_count'), 1) : 0,
            'no_show_rate' => $finished->count() ? round($noShows / $finished->count() * 100, 1) : 0,
            'cancel_rate' => $reservations->count() ? round($reservations->where('status', 'cancelled')->count() / $reservations->count() * 100, 1) : 0,
            'by_status' => $reservations->countBy('status'),
            'by_source' => $reservations->countBy('source'),
            'by_day' => array_values($byDay),
            'by_hour' => collect($byHour)->map(fn ($count, $hour) => ['hour' => sprintf('%02d:00', $hour), 'count' => $count])->values(),
            'by_weekday' => collect($byWeekday)->map(fn ($count, $day) => ['day' => $day, 'count' => $count])->values(),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));

        $reservation = Reservation::whereRelation('sites', 'site_id', $siteId)->find($id);
        if (! $reservation) {
            App::abort(404);
        }

        $reservation->delete();

        return Response::json();
    }

    /** @return array{0: int, 1: int} začátek a konec v minutách */
    protected function interval(ReservationAvailability $availability, string $timeFrom, ?string $timeTo): array
    {
        $from = SlotCalculator::toMinutes($timeFrom);
        $to = SlotCalculator::toMinutes($timeTo);
        if ($to === null || $to <= $from) {
            $to = $from + $availability->settings->default_duration_minutes;
        }

        return [$from, $to];
    }
}
