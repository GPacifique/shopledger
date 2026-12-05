<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentFinancialTransaction extends EquipmentRecord
{
    protected $fillable = [
        'shop_id', 'equipment_asset_id', 'transaction_type', 'amount', 'transaction_date',
        'reference_type', 'reference_id', 'description', 'recorded_by',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'transaction_date' => 'date'];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(EquipmentAsset::class, 'equipment_asset_id');
    }
}
