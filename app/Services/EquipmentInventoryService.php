<?php

namespace App\Services;

use App\Models\EquipmentAsset;
use App\Models\EquipmentFinancialTransaction;
use App\Models\EquipmentStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EquipmentInventoryService
{
    public const STATUSES = [
        'available', 'in_use', 'broken', 'damaged', 'stolen',
        'missing', 'not_in_use', 'under_repair', 'sold', 'disposed',
    ];

    public function register(array $attributes, User $actor): EquipmentAsset
    {
        return DB::transaction(function () use ($attributes, $actor) {
            $quantity = (int) $attributes['quantity_owned'];
            $equipment = EquipmentAsset::create(array_merge($attributes, [
                'shop_id' => $actor->shop_id,
                'created_by' => $actor->id,
                'quantity_available' => $quantity,
            ]));

            EquipmentStatusHistory::create([
                'shop_id' => $equipment->shop_id,
                'equipment_asset_id' => $equipment->id,
                'from_status' => null,
                'to_status' => 'available',
                'quantity' => $quantity,
                'changed_by' => $actor->id,
                'notes' => 'Equipment registered',
            ]);

            EquipmentFinancialTransaction::create([
                'shop_id' => $equipment->shop_id,
                'equipment_asset_id' => $equipment->id,
                'transaction_type' => 'purchase',
                'amount' => $quantity * (float) $equipment->unit_purchase_price,
                'transaction_date' => $equipment->purchase_date ?? now()->toDateString(),
                'reference_type' => 'equipment_asset',
                'reference_id' => $equipment->id,
                'description' => 'Equipment acquisition; not duplicated as an operating expense.',
                'recorded_by' => $actor->id,
            ]);

            $this->audit($equipment->shop_id, $actor->id, 'registered', 'equipment_asset', $equipment->id, null, $equipment->only(['name', 'quantity_owned', 'unit_purchase_price']));

            return $equipment;
        });
    }

    public function transition(
        EquipmentAsset $equipment,
        string $from,
        string $to,
        int $quantity,
        User $actor,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        ?float $proceeds = null,
    ): EquipmentAsset {
        if (! in_array($from, self::STATUSES, true) || ! in_array($to, self::STATUSES, true) || $from === $to) {
            throw ValidationException::withMessages(['status' => 'Choose a different valid equipment status.']);
        }

        if ($quantity < 1) {
            throw ValidationException::withMessages(['quantity' => 'Quantity must be at least one.']);
        }

        return DB::transaction(function () use ($equipment, $from, $to, $quantity, $actor, $referenceType, $referenceId, $notes, $proceeds) {
            $locked = EquipmentAsset::query()->lockForUpdate()->findOrFail($equipment->id);
            $source = "quantity_{$from}";
            $destination = "quantity_{$to}";

            if ((int) $locked->{$source} < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$locked->{$source}} item(s) are currently {$from}.",
                ]);
            }

            $before = [$source => (int) $locked->{$source}, $destination => (int) $locked->{$destination}];
            $locked->decrement($source, $quantity);
            $locked->increment($destination, $quantity);

            EquipmentStatusHistory::create([
                'shop_id' => $locked->shop_id,
                'equipment_asset_id' => $locked->id,
                'from_status' => $from,
                'to_status' => $to,
                'quantity' => $quantity,
                'changed_by' => $actor->id,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
            ]);

            if ($to === 'sold' && $proceeds !== null && $proceeds > 0) {
                EquipmentFinancialTransaction::create([
                    'shop_id' => $locked->shop_id,
                    'equipment_asset_id' => $locked->id,
                    'transaction_type' => 'disposal_proceeds',
                    'amount' => $proceeds,
                    'transaction_date' => now()->toDateString(),
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'description' => $notes,
                    'recorded_by' => $actor->id,
                ]);
            }

            $this->audit($locked->shop_id, $actor->id, 'status_changed', 'equipment_asset', $locked->id, $before, [$source => $before[$source] - $quantity, $destination => $before[$destination] + $quantity]);

            return $locked->refresh();
        });
    }

    public function reconcileInspection(
        EquipmentAsset $equipment,
        int $actualAvailable,
        int $broken,
        int $damaged,
        int $missing,
        int $stolen,
        User $actor,
        ?string $notes = null,
    ): EquipmentAsset {
        return DB::transaction(function () use ($equipment, $actualAvailable, $broken, $damaged, $missing, $stolen, $actor, $notes) {
            $locked = EquipmentAsset::query()->lockForUpdate()->findOrFail($equipment->id);

            $fixedQuantity = (int) $locked->quantity_in_use
                + (int) $locked->quantity_not_in_use
                + (int) $locked->quantity_under_repair
                + (int) $locked->quantity_sold
                + (int) $locked->quantity_disposed;
            $reportedQuantity = $actualAvailable + $broken + $damaged + $missing + $stolen;

            if ($fixedQuantity + $reportedQuantity > (int) $locked->quantity_owned) {
                throw ValidationException::withMessages([
                    'items' => 'Available and reported status quantities cannot exceed the registered quantity.',
                ]);
            }

            $before = [
                'quantity_available' => (int) $locked->quantity_available,
                'quantity_broken' => (int) $locked->quantity_broken,
                'quantity_damaged' => (int) $locked->quantity_damaged,
                'quantity_missing' => (int) $locked->quantity_missing,
                'quantity_stolen' => (int) $locked->quantity_stolen,
            ];
            $after = [
                'quantity_available' => $actualAvailable,
                'quantity_broken' => $broken,
                'quantity_damaged' => $damaged,
                'quantity_missing' => $missing,
                'quantity_stolen' => $stolen,
            ];

            $locked->update($after);

            foreach ([
                'broken' => ['quantity_broken', $broken],
                'damaged' => ['quantity_damaged', $damaged],
                'missing' => ['quantity_missing', $missing],
                'stolen' => ['quantity_stolen', $stolen],
            ] as $status => [$column, $reported]) {
                $difference = $reported - $before[$column];
                if ($difference === 0) {
                    continue;
                }

                EquipmentStatusHistory::create([
                    'shop_id' => $locked->shop_id,
                    'equipment_asset_id' => $locked->id,
                    'from_status' => $difference > 0 ? 'available' : $status,
                    'to_status' => $difference > 0 ? $status : 'available',
                    'quantity' => abs($difference),
                    'changed_by' => $actor->id,
                    'notes' => $notes ?? 'Daily equipment inspection reconciliation',
                ]);
            }

            $this->audit(
                $locked->shop_id,
                $actor->id,
                'inspection_reconciled',
                'equipment_asset',
                $locked->id,
                $before,
                $after,
            );

            return $locked->refresh();
        });
    }

    public function audit(
        int $shopId,
        ?int $userId,
        string $action,
        string $entityType,
        ?int $entityId,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): void {
        DB::table('equipment_audit_logs')->insert([
            'shop_id' => $shopId,
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues === null ? null : json_encode($oldValues, JSON_THROW_ON_ERROR),
            'new_values' => $newValues === null ? null : json_encode($newValues, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
