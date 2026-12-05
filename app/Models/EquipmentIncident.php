<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentIncident extends EquipmentRecord
{
    protected $fillable = [
        'shop_id', 'equipment_asset_id', 'equipment_event_id', 'reported_by', 'approved_by',
        'reference', 'occurred_at', 'category', 'source_status', 'resulting_status', 'quantity', 'description',
        'department', 'evidence_path', 'estimated_loss', 'approval_status', 'approved_at',
    ];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'approved_at' => 'datetime', 'estimated_loss' => 'decimal:2'];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(EquipmentAsset::class, 'equipment_asset_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(EquipmentEvent::class, 'equipment_event_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
