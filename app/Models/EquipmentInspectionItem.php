<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentInspectionItem extends EquipmentRecord
{
    protected $fillable = [
        'shop_id', 'equipment_inspection_id', 'equipment_asset_id', 'expected_available',
        'actual_available', 'broken_quantity', 'damaged_quantity', 'missing_quantity',
        'stolen_quantity', 'condition', 'notes', 'photo_path', 'discrepancy',
    ];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(EquipmentInspection::class, 'equipment_inspection_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(EquipmentAsset::class, 'equipment_asset_id');
    }
}
