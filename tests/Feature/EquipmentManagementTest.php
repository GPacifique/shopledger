<?php

namespace Tests\Feature;

use App\Models\EquipmentAsset;
use App\Models\EquipmentFinancialTransaction;
use App\Models\EquipmentIncident;
use App\Models\EquipmentStatusHistory;
use App\Models\Shop;
use App\Models\User;
use App\Services\EquipmentInventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EquipmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_and_status_changes_keep_auditable_balances_without_creating_purchase_expenses(): void
    {
        $user = $this->shopUser('shop_admin', 'equipment-shop');
        $equipment = app(EquipmentInventoryService::class)->register([
            'name' => 'Dining chairs',
            'category' => 'Furniture',
            'tracking_type' => 'bulk',
            'quantity_owned' => 12,
            'unit_purchase_price' => 25,
            'purchase_date' => today()->toDateString(),
        ], $user);

        $this->assertSame(12, $equipment->fresh()->quantity_available);
        $this->assertDatabaseHas('equipment_financial_transactions', [
            'equipment_asset_id' => $equipment->id,
            'transaction_type' => 'purchase',
            'amount' => 300,
        ]);
        $this->assertDatabaseCount('expenses', 0);

        app(EquipmentInventoryService::class)->transition($equipment, 'available', 'in_use', 3, $user, 'equipment_event', 10);
        $this->assertSame(9, $equipment->fresh()->quantity_available);
        $this->assertSame(3, $equipment->fresh()->quantity_in_use);
        $this->assertDatabaseCount('equipment_status_histories', 2);

        try {
            app(EquipmentInventoryService::class)->transition($equipment, 'available', 'broken', 10, $user);
            $this->fail('A status movement must not exceed the source balance.');
        } catch (ValidationException) {
            $this->assertSame(9, $equipment->fresh()->quantity_available);
            $this->assertDatabaseCount('equipment_status_histories', 2);
        }
    }

    public function test_equipment_route_does_not_expose_another_shop_asset(): void
    {
        $owner = $this->shopUser('shop_admin', 'first-equipment-shop');
        $asset = EquipmentAsset::create([
            'shop_id' => $owner->shop_id,
            'created_by' => $owner->id,
            'name' => 'Coffee machine',
            'category' => 'Kitchen',
            'tracking_type' => 'individual',
            'quantity_owned' => 1,
            'quantity_available' => 1,
            'unit_purchase_price' => 300,
        ]);

        $otherUser = $this->shopUser('shop_admin', 'second-equipment-shop');
        $this->actingAs($otherUser)
            ->get(route('equipment.show', $asset->id))
            ->assertNotFound();
    }

    public function test_equipment_dashboard_displays_for_an_authorized_shop_user(): void
    {
        $user = $this->shopUser('shop_admin', 'dashboard-equipment-shop');

        $this->withoutVite()->actingAs($user);
        $this->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Equipment &amp; Assets', false);

        foreach (['register', 'inspections', 'movements', 'damaged', 'missing_stolen', 'events', 'incidents', 'maintenance', 'financial', 'disposals'] as $type) {
            $this->get(route('equipment.reports', ['type' => $type]))->assertOk();
        }

        $this->get(route('equipment.export.xlsx'))->assertOk();
        $this->get(route('equipment.export.pdf'))->assertOk();
    }

    public function test_incident_without_event_is_reported_and_rejects_unavailable_quantity(): void
    {
        $user = $this->shopUser('shop_admin', 'incident-equipment-shop');
        $equipment = app(EquipmentInventoryService::class)->register([
            'name' => 'Bar stools',
            'category' => 'Furniture',
            'tracking_type' => 'bulk',
            'quantity_owned' => 5,
            'unit_purchase_price' => 20,
            'purchase_date' => today()->toDateString(),
        ], $user);

        $this->actingAs($user)
            ->from(route('equipment.index'))
            ->post(route('equipment.incidents.store'), [
                'equipment_asset_id' => $equipment->id,
                'occurred_at' => now()->format('Y-m-d\TH:i'),
                'category' => 'breakage',
                'source_status' => 'available',
                'resulting_status' => 'broken',
                'quantity' => 2,
                'description' => 'Two stools were damaged.',
                'estimated_loss' => 40,
            ])
            ->assertRedirect(route('equipment.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('equipment_incidents', [
            'equipment_asset_id' => $equipment->id,
            'equipment_event_id' => null,
            'quantity' => 2,
            'category' => 'breakage',
            'approval_status' => 'pending',
        ]);

        $this->actingAs($user)
            ->from(route('equipment.index'))
            ->post(route('equipment.incidents.store'), [
                'equipment_asset_id' => $equipment->id,
                'occurred_at' => now()->format('Y-m-d\TH:i'),
                'category' => 'breakage',
                'source_status' => 'available',
                'resulting_status' => 'broken',
                'quantity' => 6,
                'description' => 'Quantity exceeds available units.',
                'estimated_loss' => 120,
            ])
            ->assertRedirect(route('equipment.index'))
            ->assertSessionHasErrors(['quantity']);

        $this->assertSame(1, EquipmentIncident::count());
    }

    public function test_inspection_reconciles_reported_status_quantities(): void
    {
        $user = $this->shopUser('shop_admin', 'inspection-equipment-shop');
        $equipment = app(EquipmentInventoryService::class)->register([
            'name' => 'Wine glasses',
            'category' => 'Glassware',
            'tracking_type' => 'bulk',
            'quantity_owned' => 20,
            'unit_purchase_price' => 5,
            'purchase_date' => today()->toDateString(),
        ], $user);

        $this->actingAs($user)
            ->post(route('equipment.inspections.store'), [
                'inspection_type' => 'closing',
                'inspected_at' => now()->format('Y-m-d\TH:i'),
                'items' => [[
                    'equipment_asset_id' => $equipment->id,
                    'actual_available' => 14,
                    'broken_quantity' => 3,
                    'damaged_quantity' => 1,
                    'missing_quantity' => 1,
                    'stolen_quantity' => 1,
                ]],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $equipment = $equipment->fresh();
        $this->assertSame(14, $equipment->quantity_available);
        $this->assertSame(3, $equipment->quantity_broken);
        $this->assertSame(1, $equipment->quantity_damaged);
        $this->assertSame(1, $equipment->quantity_missing);
        $this->assertSame(1, $equipment->quantity_stolen);
        $this->assertDatabaseHas('equipment_status_histories', [
            'equipment_asset_id' => $equipment->id,
            'to_status' => 'broken',
            'quantity' => 3,
        ]);
    }

    private function shopUser(string $role, string $shopName): User
    {
        $user = User::factory()->create([
            'role' => $role,
            'email_verified_at' => now(),
        ]);
        $shop = Shop::create([
            'business_name' => $shopName,
            'business_type' => 'Hospitality',
            'registration_number' => strtoupper($shopName),
            'email' => $shopName . '@example.com',
            'country' => 'Rwanda',
            'city' => 'Kigali',
            'address' => '1 Main Street',
            'slug' => $shopName,
            'status' => 'approved',
            'created_by' => $user->id,
        ]);
        $user->update(['shop_id' => $shop->id]);

        return $user->fresh();
    }
}
