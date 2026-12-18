<?php

namespace App\Models\PersonalGrowth;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanSection extends Model
{
    use HasPersonalGrowthTasks;

    protected $table = 'plan_sections';

    protected $fillable = [
        'category',
        'notes',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function checkpoints(): HasMany
    {
        return $this->hasMany(PlanCheckpoint::class)->orderBy('date')->orderBy('position')->orderBy('id');
    }

    public function getLabelAttribute(): string
    {
        return Plan::CATEGORIES[$this->category] ?? $this->category;
    }

    /**
     * Sync checkpointů z formuláře: existující (id) aktualizuje, nové vytvoří, chybějící smaže.
     *
     * @param  array<int, array{id?: int|null, date?: string, title?: string, is_done?: bool}>  $checkpoints
     */
    public function syncCheckpoints(array $checkpoints): void
    {
        $keepIds = [];

        foreach (array_values($checkpoints) as $position => $data) {
            $title = trim((string) ($data['title'] ?? ''));
            if ($title === '' || empty($data['date'])) {
                continue;
            }

            $checkpoint = ! empty($data['id'])
                ? $this->checkpoints()->whereKey($data['id'])->first()
                : null;
            $checkpoint ??= $this->checkpoints()->make();

            $isDone = (bool) ($data['is_done'] ?? false);
            $checkpoint->title = $title;
            $checkpoint->date = Carbon::parse($data['date'])->toDateString();
            $checkpoint->position = $position;
            if ($isDone !== (bool) $checkpoint->is_done || ! $checkpoint->exists) {
                $checkpoint->done_at = $isDone ? now() : null;
            }
            $checkpoint->is_done = $isDone;
            $checkpoint->save();

            $keepIds[] = $checkpoint->id;
        }

        $this->checkpoints()->whereNotIn('id', $keepIds)->delete();
    }
}
