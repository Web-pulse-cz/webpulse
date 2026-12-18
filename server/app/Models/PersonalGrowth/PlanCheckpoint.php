<?php

namespace App\Models\PersonalGrowth;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanCheckpoint extends Model
{
    protected $table = 'plan_checkpoints';

    protected $fillable = [
        'date',
        'title',
        'is_done',
        'done_at',
        'position',
    ];

    protected $casts = [
        'date' => 'date',
        'is_done' => 'boolean',
        'done_at' => 'datetime',
        'position' => 'integer',
    ];

    public function section(): BelongsTo
    {
        return $this->belongsTo(PlanSection::class, 'plan_section_id');
    }
}
