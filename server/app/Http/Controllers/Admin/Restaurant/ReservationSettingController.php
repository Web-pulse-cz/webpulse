<?php

namespace App\Http\Controllers\Admin\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\ReservationSetting;
use App\Models\Restaurant\TableBlock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;

/**
 * Nastavení provozu restaurace pro rezervace: otevírací doba, délky, kapacity, upozornění, výjimky.
 */
class ReservationSettingController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));

        return Response::json($this->payload(ReservationSetting::forSite($siteId)));
    }

    public function store(Request $request): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));

        $validator = Validator::make($request->all(), [
            'opening_hours' => 'required|array|size:7',
            'opening_hours.*.day' => 'required|integer|between:1,7',
            'opening_hours.*.closed' => 'boolean',
            'opening_hours.*.open' => 'nullable|date_format:H:i',
            'opening_hours.*.close' => 'nullable|date_format:H:i',
            'slot_interval_minutes' => 'required|integer|in:10,15,20,30,60',
            'default_duration_minutes' => 'required|integer|min:15|max:720',
            'last_booking_offset_minutes' => 'required|integer|min:0|max:480',
            'min_notice_minutes' => 'required|integer|min:0|max:10080',
            'booking_horizon_days' => 'required|integer|min:1|max:365',
            'max_party_size' => 'required|integer|min:1|max:200',
            'max_guests_per_slot' => 'nullable|integer|min:1|max:2000',
            'online_enabled' => 'boolean',
            'auto_confirm' => 'boolean',
            'notify_email' => 'nullable|email|max:255',
            'send_guest_confirmation' => 'boolean',
            'reminder_enabled' => 'boolean',
            'reminder_hours_before' => 'required|integer|min:1|max:168',
            'exceptions' => 'nullable|array',
            'exceptions.*.date' => 'required|date',
            'exceptions.*.is_closed' => 'boolean',
            'exceptions.*.open' => 'nullable|date_format:H:i',
            'exceptions.*.close' => 'nullable|date_format:H:i',
            'exceptions.*.note' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return Response::json($validator->errors(), 400);
        }

        foreach ($request->get('opening_hours') as $row) {
            if (empty($row['closed']) && (empty($row['open']) || empty($row['close']) || $row['close'] <= $row['open'])) {
                return Response::json(['message' => 'U otevřených dnů vyplňte čas otevření a zavření (zavření musí být později než otevření).'], 400);
            }
        }

        try {
            DB::beginTransaction();
            $setting = ReservationSetting::firstOrNew(['site_id' => $siteId]);
            $setting->fill($request->only([
                'opening_hours', 'slot_interval_minutes', 'default_duration_minutes', 'last_booking_offset_minutes',
                'min_notice_minutes', 'booking_horizon_days', 'max_party_size', 'max_guests_per_slot',
                'online_enabled', 'auto_confirm', 'notify_email', 'send_guest_confirmation',
                'reminder_enabled', 'reminder_hours_before',
            ]));
            $setting->site_id = $siteId;
            $setting->save();

            $setting->exceptions()->delete();
            foreach ($request->get('exceptions', []) as $exception) {
                $setting->exceptions()->updateOrCreate(
                    ['date' => $exception['date']],
                    [
                        'is_closed' => (bool) ($exception['is_closed'] ?? true),
                        'open' => ($exception['is_closed'] ?? true) ? null : ($exception['open'] ?? null),
                        'close' => ($exception['is_closed'] ?? true) ? null : ($exception['close'] ?? null),
                        'note' => $exception['note'] ?? null,
                    ],
                );
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Reservation settings save error: '.$e->getMessage());

            return Response::json(['message' => 'Nastavení se nepodařilo uložit.'], 500);
        }

        return Response::json($this->payload(ReservationSetting::forSite($siteId)));
    }

    protected function payload(ReservationSetting $setting): array
    {
        return [
            'id' => $setting->id,
            'opening_hours' => $setting->opening_hours ?: ReservationSetting::defaultOpeningHours(),
            'slot_interval_minutes' => $setting->slot_interval_minutes,
            'default_duration_minutes' => $setting->default_duration_minutes,
            'last_booking_offset_minutes' => $setting->last_booking_offset_minutes,
            'min_notice_minutes' => $setting->min_notice_minutes,
            'booking_horizon_days' => $setting->booking_horizon_days,
            'max_party_size' => $setting->max_party_size,
            'max_guests_per_slot' => $setting->max_guests_per_slot,
            'online_enabled' => $setting->online_enabled,
            'auto_confirm' => $setting->auto_confirm,
            'notify_email' => $setting->notify_email,
            'send_guest_confirmation' => $setting->send_guest_confirmation,
            'reminder_enabled' => $setting->reminder_enabled,
            'reminder_hours_before' => $setting->reminder_hours_before,
            'exceptions' => $setting->exceptions->map(fn ($e) => [
                'id' => $e->id,
                'date' => $e->date?->toDateString(),
                'is_closed' => $e->is_closed,
                'open' => $e->open ? substr($e->open, 0, 5) : null,
                'close' => $e->close ? substr($e->close, 0, 5) : null,
                'note' => $e->note,
            ])->values(),
            'upcoming_blocks' => TableBlock::query()
                ->with('restaurantTable')
                ->where('site_id', $setting->site_id)
                ->where('date', '>=', now()->toDateString())
                ->orderBy('date')->orderBy('time_from')
                ->limit(100)
                ->get()
                ->map(fn ($b) => TableBlockController::format($b))
                ->values(),
        ];
    }
}
