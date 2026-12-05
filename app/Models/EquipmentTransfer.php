<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentTransfer extends EquipmentRecord
{
    protected $fillable = [
        'shop_id', 'equipment_asset_id', 'sent_by', 'received_by', 'from_location',
        'to_location', 'quantity', 'sent_at', 'received_at', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'received_at' => 'datetime'];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(EquipmentAsset::class, 'equipment_asset_id');
    }
}
