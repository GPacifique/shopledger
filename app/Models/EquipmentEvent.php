<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentEvent extends EquipmentRecord
{
    protected $fillable = [
        'shop_id', 'created_by', 'name', 'event_type', 'venue', 'starts_at', 'ends_at',
        'status', 'notes', 'evidence_path',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(EquipmentEventItem::class);
    }
}
