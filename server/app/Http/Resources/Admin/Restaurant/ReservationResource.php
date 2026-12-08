<?php

namespace App\Http\Resources\Admin\Restaurant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'table_id' => $this->table_id,
            'table_number' => $this->restaurantTable?->number,
            'table_name' => $this->restaurantTable?->name,
            'extra_table_ids' => $this->whenLoaded('extraTables', fn () => $this->extraTables->pluck('id')->map(fn ($id) => (int) $id)->values(), []),
            'extra_table_numbers' => $this->whenLoaded('extraTables', fn () => $this->extraTables->pluck('number')->values(), []),
            'table_label' => collect([$this->restaurantTable?->number])
                ->merge($this->relationLoaded('extraTables') ? $this->extraTables->pluck('number') : [])
                ->filter()->implode(' + '),
            'date' => $this->date?->format('Y-m-d'),
            'time_from' => $this->time_from ? substr($this->time_from, 0, 5) : null,
            'time_to' => $this->time_to ? substr($this->time_to, 0, 5) : null,
            'guest_first_name' => $this->guest_first_name,
            'guest_last_name' => $this->guest_last_name,
            'guest_full_name' => $this->guest_full_name,
            'guest_phone_prefix' => $this->guest_phone_prefix,
            'guest_phone' => $this->guest_phone,
            'guest_email' => $this->guest_email,
            'guests_count' => $this->guests_count,
            'customer_id' => $this->customer_id,
            'is_registered_customer' => $this->is_registered_customer,
            'customer_name' => $this->customer?->full_name,
            'status' => $this->status,
            'source' => $this->source,
            'note' => $this->note,
            'reminder_sent_at' => $this->reminder_sent_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
