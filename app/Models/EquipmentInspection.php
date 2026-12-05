<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentInspection extends EquipmentRecord
{
    protected $fillable = [
        'shop_id', 'inspection_type', 'inspected_at', 'submitted_by', 'notes', 'photo_path',
    ];

    protected function casts(): array
    {
        return ['inspected_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(EquipmentInspectionItem::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
