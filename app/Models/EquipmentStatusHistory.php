<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentStatusHistory extends EquipmentRecord
{
    protected $fillable = [
        'shop_id', 'equipment_asset_id', 'from_status', 'to_status', 'quantity',
        'changed_by', 'reference_type', 'reference_id', 'notes',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(EquipmentAsset::class, 'equipment_asset_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
