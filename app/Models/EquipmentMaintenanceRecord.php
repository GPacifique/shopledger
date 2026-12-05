<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentMaintenanceRecord extends EquipmentRecord
{
    protected $fillable = [
        'shop_id', 'equipment_asset_id', 'created_by', 'expense_id', 'repair_provider', 'quantity', 'cost',
        'cost_status', 'started_at', 'completed_at', 'status', 'description', 'resolution',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(EquipmentAsset::class, 'equipment_asset_id');
    }
}
