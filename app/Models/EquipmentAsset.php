<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EquipmentAsset extends EquipmentRecord
{
    use SoftDeletes;

    protected $fillable = [
        'shop_id', 'supplier_id', 'created_by', 'name', 'description', 'category',
        'subcategory', 'tracking_type', 'asset_code', 'serial_number', 'quantity_owned',
        'quantity_available', 'quantity_in_use', 'quantity_broken', 'quantity_damaged',
        'quantity_stolen', 'quantity_missing', 'quantity_not_in_use', 'quantity_under_repair',
        'quantity_sold', 'quantity_disposed', 'unit_purchase_price', 'purchase_date',
        'location', 'condition', 'image_path', 'invoice_path',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'unit_purchase_price' => 'decimal:2',
        ];
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(EquipmentStatusHistory::class)->latest();
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(EquipmentIncident::class);
    }

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(EquipmentMaintenanceRecord::class);
    }

    public function financialTransactions(): HasMany
    {
        return $this->hasMany(EquipmentFinancialTransaction::class);
    }
}
