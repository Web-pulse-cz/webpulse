<?php

namespace App\Models\PersonalGrowth;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    /** Pevné kategorie každého plánu (klíč => název), v tomto pořadí se zobrazují. */
    public const CATEGORIES = [
        'family' => 'Rodina a vztahy',
        'finance' => 'Finance',
        'health' => 'Zdraví',
        'personal_growth' => 'Osobní růst',
        'business' => 'Růst byznysu',
    ];

    protected $table = 'plans';

    protected $fillable = [
        'name',
        'date_from',
        'date_to',
        'is_selected',
    ];

    protected $casts = [
        'date_from' => 'date',
        'date_to' => 'date',
        'is_selected' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Sekce maže DB kaskádou, ale polymorfní úkoly je potřeba smazat přes model.
        static::deleting(function (Plan $plan) {
            $plan->sections()->get()->each->delete();
        });
    }

    public function sections(): HasMany
    {
        return $this->hasMany(PlanSection::class);
    }

    /** Doplní chybějící kategorie (nový plán, případně později přidaná kategorie). */
    public function ensureSections(): void
    {
        $existing = $this->sections()->pluck('category')->all();

        foreach (array_keys(self::CATEGORIES) as $category) {
            if (! in_array($category, $existing, true)) {
                $this->sections()->create(['category' => $category]);
            }
        }
    }

    /** Načte sekce včetně úkolů a checkpointů, seřazené podle pořadí kategorií. */
    public function loadFull(): self
    {
        $this->ensureSections();
        $this->load(['sections.tasks', 'sections.checkpoints']);

        $order = array_flip(array_keys(self::CATEGORIES));
        $this->setRelation(
            'sections',
            $this->sections
                ->filter(fn (PlanSection $section) => isset($order[$section->category]))
                ->sortBy(fn (PlanSection $section) => $order[$section->category])
                ->values()
        );

        return $this;
    }

    /** Označí plán jako vybraný a ostatním plánům uživatele výběr zruší. */
    public function markSelected(): void
    {
        static::query()
            ->where('user_id', $this->user_id)
            ->whereKeyNot($this->id)
            ->where('is_selected', true)
            ->update(['is_selected' => false]);

        if (! $this->is_selected) {
            $this->is_selected = true;
            $this->save();
        }
    }
}
