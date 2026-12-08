<?php

namespace App\Http\Controllers\Admin\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\RestaurantTable;
use App\Models\Restaurant\TableBlock;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;

/**
 * Blokace stolu (nebo celé restaurace) – např. terasa zavřená kvůli počasí, akce, oprava.
 */
class TableBlockController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));

        $blocks = TableBlock::with('restaurantTable')
            ->where('site_id', $siteId)
            ->when($request->get('date_from'), fn ($q, $d) => $q->where('date', '>=', $d))
            ->when($request->get('date_to'), fn ($q, $d) => $q->where('date', '<=', $d))
            ->orderBy('date')->orderBy('time_from')
            ->get();

        return Response::json($blocks->map(fn ($b) => self::format($b))->values());
    }

    /** Uloží blokaci; table_ids prázdné = celá restaurace (vytvoří se jeden záznam na stůl). */
    public function store(Request $request): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));

        $validator = Validator::make($request->all(), [
            'date' => 'required|date',
            'date_to' => 'nullable|date|after_or_equal:date',
            'table_ids' => 'nullable|array',
            'table_ids.*' => 'integer',
            'time_from' => 'nullable|date_format:H:i',
            'time_to' => 'nullable|date_format:H:i|required_with:time_from|after:time_from',
            'reason' => 'nullable|string|max:255',
        ]);
        if ($validator->fails()) {
            return Response::json($validator->errors(), 400);
        }

        $tableIds = array_map('intval', (array) $request->get('table_ids', []));
        if ($tableIds) {
            $valid = RestaurantTable::whereRelation('sites', 'site_id', $siteId)->whereIn('id', $tableIds)->count();
            if ($valid !== count($tableIds)) {
                return Response::json(['message' => 'Stůl nepatří k tomuto webu.'], 404);
            }
        }

        $created = [];
        $date = Carbon::parse($request->get('date'));
        $end = Carbon::parse($request->get('date_to', $request->get('date')));
        if ($date->diffInDays($end) > 62) {
            return Response::json(['message' => 'Blokovat lze najednou nejvýše 2 měsíce.'], 400);
        }
        for ($d = $date->copy(); $d->lte($end); $d->addDay()) {
            foreach ($tableIds ?: [null] as $tableId) {
                $created[] = TableBlock::create([
                    'site_id' => $siteId,
                    'table_id' => $tableId,
                    'date' => $d->toDateString(),
                    'time_from' => $request->get('time_from'),
                    'time_to' => $request->get('time_from') ? $request->get('time_to') : null,
                    'reason' => $request->get('reason'),
                ]);
            }
        }

        return Response::json(collect($created)->map(fn ($b) => self::format($b->load('restaurantTable')))->values());
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $siteId = $this->handleSite($request->header('X-Site-Hash'));
        $block = TableBlock::where('site_id', $siteId)->find($id);
        if (! $block) {
            App::abort(404);
        }
        $block->delete();

        return Response::json();
    }

    public static function format(TableBlock $b): array
    {
        return [
            'id' => $b->id,
            'date' => $b->date?->toDateString(),
            'table_id' => $b->table_id,
            'table_number' => $b->restaurantTable?->number,
            'time_from' => $b->time_from ? substr($b->time_from, 0, 5) : null,
            'time_to' => $b->time_to ? substr($b->time_to, 0, 5) : null,
            'reason' => $b->reason,
        ];
    }
}
