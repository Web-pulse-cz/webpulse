<?php

namespace App\Http\Controllers\Admin\PersonalGrowth;

use App\Http\Resources\Admin\PersonalGrowth\PlanResource;
use App\Models\PersonalGrowth\Plan;
use App\Models\PersonalGrowth\PlanSection;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PlanController extends PersonalGrowthController
{
    /** Seznam plánů uživatele (pro výběr), bez obsahu kategorií. */
    public function index(Request $request): JsonResponse
    {
        $query = Plan::query()->where('user_id', $request->user()->id);

        $search = trim((string) $request->get('search', ''));
        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $plans = $query->orderBy('date_from', 'desc')->orderBy('id', 'desc')->get();

        return Response::json(PlanResource::collection($plans));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $plan = $this->findOwned(Plan::class, $request, $id);

        return Response::json(PlanResource::make($plan->loadFull()));
    }

    /**
     * Vytvoření plánu (stačí název + období) nebo uložení celého plánu včetně kategorií.
     * Nově vytvořený plán se rovnou stane vybraným.
     */
    public function store(Request $request, ?int $id = null): JsonResponse
    {
        $plan = $id ? $this->findOwned(Plan::class, $request, $id) : new Plan;

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'sections' => 'nullable|array',
            'sections.*.category' => ['required', 'string', Rule::in(array_keys(Plan::CATEGORIES))],
            'sections.*.notes' => 'nullable|string',
            'sections.*.tasks' => 'nullable|array',
            'sections.*.tasks.*.id' => 'nullable|integer',
            'sections.*.tasks.*.title' => 'nullable|string|max:500',
            'sections.*.tasks.*.is_done' => 'boolean',
            'sections.*.tasks.*.is_important' => 'boolean',
            'sections.*.checkpoints' => 'nullable|array',
            'sections.*.checkpoints.*.id' => 'nullable|integer',
            'sections.*.checkpoints.*.date' => 'required|date|after_or_equal:date_from|before_or_equal:date_to',
            'sections.*.checkpoints.*.title' => 'required|string|max:500',
            'sections.*.checkpoints.*.is_done' => 'boolean',
        ], [
            'date_to.after_or_equal' => 'Konec období nesmí být před jeho začátkem.',
            'sections.*.checkpoints.*.date.required' => 'Checkpoint musí mít datum.',
            'sections.*.checkpoints.*.date.after_or_equal' => 'Datum checkpointu musí spadat do období plánu.',
            'sections.*.checkpoints.*.date.before_or_equal' => 'Datum checkpointu musí spadat do období plánu.',
            'sections.*.checkpoints.*.title.required' => 'Checkpoint musí mít popis.',
        ]);

        if ($validator->fails()) {
            return Response::json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $isNew = ! $plan->exists;

            $plan->fill($request->only(['name', 'date_from', 'date_to']));
            $plan->user_id = $request->user()->id;
            $plan->save();

            $plan->ensureSections();

            if ($request->has('sections')) {
                $this->syncSections($plan, $request->get('sections') ?? []);
            }

            if ($isNew) {
                $plan->markSelected();
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return Response::json(['message' => 'Plán se nepodařilo uložit.'], 500);
        }

        return Response::json(PlanResource::make($plan->fresh()->loadFull()));
    }

    /** Uloží výběr plánu — zůstane vybraný, dokud ho uživatel ručně nezmění. */
    public function select(Request $request, int $id): JsonResponse
    {
        $plan = $this->findOwned(Plan::class, $request, $id);
        $plan->markSelected();

        return Response::json(PlanResource::make($plan->loadFull()));
    }

    /**
     * Duplikace plánu do nového období: poznámky a úkoly (jako nehotové) se zkopírují,
     * checkpointy se posunou o stejný počet dní a nehotové se zarovnají do nového období.
     */
    public function duplicate(Request $request, int $id): JsonResponse
    {
        $source = $this->findOwned(Plan::class, $request, $id);
        $source->loadFull();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
        ], [
            'date_to.after_or_equal' => 'Konec období nesmí být před jeho začátkem.',
        ]);

        if ($validator->fails()) {
            return Response::json(['errors' => $validator->errors()], 422);
        }

        $from = Carbon::parse($request->get('date_from'))->startOfDay();
        $to = Carbon::parse($request->get('date_to'))->startOfDay();
        $shiftDays = (int) $source->date_from->startOfDay()->diffInDays($from, false);

        try {
            DB::beginTransaction();

            $plan = new Plan;
            $plan->fill([
                'name' => $request->get('name'),
                'date_from' => $from->toDateString(),
                'date_to' => $to->toDateString(),
            ]);
            $plan->user_id = $request->user()->id;
            $plan->save();
            $plan->ensureSections();

            $targets = $plan->sections()->get()->keyBy('category');

            /** @var PlanSection $sourceSection */
            foreach ($source->sections as $sourceSection) {
                /** @var PlanSection|null $target */
                $target = $targets->get($sourceSection->category);
                if (! $target) {
                    continue;
                }

                $target->notes = $sourceSection->notes;
                $target->save();

                $target->syncTasks($sourceSection->tasks->map(fn ($task) => [
                    'title' => $task->title,
                    'is_done' => false,
                    'is_important' => $task->is_important,
                ])->all());

                $target->syncCheckpoints($sourceSection->checkpoints->map(function ($checkpoint) use ($shiftDays, $from, $to) {
                    $date = $checkpoint->date->copy()->addDays($shiftDays);
                    if ($date->lt($from)) {
                        $date = $from->copy();
                    } elseif ($date->gt($to)) {
                        $date = $to->copy();
                    }

                    return [
                        'date' => $date->toDateString(),
                        'title' => $checkpoint->title,
                        'is_done' => false,
                    ];
                })->all());
            }

            $plan->markSelected();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return Response::json(['message' => 'Plán se nepodařilo zduplikovat.'], 500);
        }

        return Response::json(PlanResource::make($plan->fresh()->loadFull()));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $plan = $this->findOwned(Plan::class, $request, $id);
        $wasSelected = $plan->is_selected;

        DB::transaction(function () use ($plan, $wasSelected, $request) {
            $plan->delete();

            // Smazaný byl vybraný → vybere se nejnovější zbývající plán.
            if ($wasSelected) {
                Plan::query()
                    ->where('user_id', $request->user()->id)
                    ->orderBy('date_from', 'desc')
                    ->orderBy('id', 'desc')
                    ->first()
                    ?->markSelected();
            }
        });

        return Response::json();
    }

    /** @param  array<int, array<string, mixed>>  $sections */
    private function syncSections(Plan $plan, array $sections): void
    {
        $byCategory = $plan->sections()->get()->keyBy('category');

        foreach ($sections as $data) {
            /** @var PlanSection|null $section */
            $section = $byCategory->get($data['category'] ?? null);
            if (! $section) {
                continue;
            }

            $section->notes = $data['notes'] ?? null;
            $section->save();

            $section->syncTasks($data['tasks'] ?? []);
            $section->syncCheckpoints($data['checkpoints'] ?? []);
        }
    }
}
