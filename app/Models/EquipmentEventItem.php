<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentEventItem extends EquipmentRecord
{
    protected $fillable = [
        'shop_id', 'equipment_event_id', 'equipment_asset_id', 'quantity_issued',
        'quantity_returned', 'quantity_broken', 'quantity_damaged', 'quantity_missing',
        'quantity_stolen', 'notes', 'evidence_path',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(EquipmentEvent::class, 'equipment_event_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(EquipmentAsset::class, 'equipment_asset_id');
    }
}
