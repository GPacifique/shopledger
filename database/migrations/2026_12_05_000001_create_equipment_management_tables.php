<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('category');
            $table->string('subcategory')->nullable();
            $table->enum('tracking_type', ['individual', 'bulk'])->default('bulk');
            $table->string('asset_code')->nullable();
            $table->string('serial_number')->nullable();
            $table->unsignedInteger('quantity_owned');
            foreach (['available', 'in_use', 'broken', 'damaged', 'stolen', 'missing', 'not_in_use', 'under_repair', 'sold', 'disposed'] as $bucket) {
                $table->unsignedInteger("quantity_{$bucket}")->default(0);
            }
            $table->decimal('unit_purchase_price', 14, 2)->default(0);
            $table->date('purchase_date')->nullable();
            $table->string('location')->nullable();
            $table->string('condition')->nullable();
            $table->string('image_path')->nullable();
            $table->string('invoice_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['shop_id', 'asset_code']);
            $table->unique(['shop_id', 'serial_number']);
            $table->index(['shop_id', 'category']);
        });

        Schema::create('equipment_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_asset_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->unsignedInteger('quantity');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('equipment_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->enum('inspection_type', ['opening', 'closing']);
            $table->dateTime('inspected_at');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'inspected_at']);
        });

        Schema::create('equipment_inspection_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_inspection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_asset_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('expected_available');
            $table->unsignedInteger('actual_available');
            $table->unsignedInteger('broken_quantity')->default(0);
            $table->unsignedInteger('damaged_quantity')->default(0);
            $table->unsignedInteger('missing_quantity')->default(0);
            $table->unsignedInteger('stolen_quantity')->default(0);
            $table->string('condition')->nullable();
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->integer('discrepancy')->default(0);
            $table->timestamps();
            $table->unique(['equipment_inspection_id', 'equipment_asset_id'], 'equipment_inspection_asset_unique');
        });

        Schema::create('equipment_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('event_type');
            $table->string('venue')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('status')->default('planned');
            $table->text('notes')->nullable();
            $table->string('evidence_path')->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'starts_at']);
        });

        Schema::create('equipment_event_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_asset_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity_issued')->default(0);
            $table->unsignedInteger('quantity_returned')->default(0);
            $table->unsignedInteger('quantity_broken')->default(0);
            $table->unsignedInteger('quantity_damaged')->default(0);
            $table->unsignedInteger('quantity_missing')->default(0);
            $table->unsignedInteger('quantity_stolen')->default(0);
            $table->text('notes')->nullable();
            $table->string('evidence_path')->nullable();
            $table->timestamps();
            $table->unique(['equipment_event_id', 'equipment_asset_id'], 'equipment_event_asset_unique');
        });

        Schema::create('equipment_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_event_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference');
            $table->dateTime('occurred_at');
            $table->enum('category', ['breakage', 'theft', 'loss', 'damage', 'shortage']);
            $table->string('source_status')->default('available');
            $table->string('resulting_status');
            $table->unsignedInteger('quantity');
            $table->text('description');
            $table->string('department')->nullable();
            $table->string('evidence_path')->nullable();
            $table->decimal('estimated_loss', 14, 2)->default(0);
            $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['shop_id', 'reference']);
            $table->index(['shop_id', 'occurred_at']);
        });

        Schema::create('equipment_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_location');
            $table->string('to_location');
            $table->unsignedInteger('quantity');
            $table->dateTime('sent_at');
            $table->dateTime('received_at')->nullable();
            $table->enum('status', ['in_transit', 'received', 'cancelled'])->default('in_transit');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'status']);
        });

        Schema::create('equipment_maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('expense_id')->nullable()->unique()->constrained('expenses')->nullOnDelete();
            $table->string('repair_provider')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('cost', 14, 2)->default(0);
            $table->enum('cost_status', ['paid', 'unpaid'])->default('unpaid');
            $table->dateTime('started_at');
            $table->dateTime('completed_at')->nullable();
            $table->enum('status', ['in_progress', 'completed'])->default('in_progress');
            $table->text('description');
            $table->text('resolution')->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'status']);
        });

        Schema::create('equipment_financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_asset_id')->nullable()->constrained()->nullOnDelete();
            $table->string('transaction_type');
            $table->decimal('amount', 14, 2);
            $table->date('transaction_date');
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['shop_id', 'transaction_type', 'transaction_date'], 'equipment_financial_reporting_idx');
        });

        Schema::create('equipment_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_audit_logs');
        Schema::dropIfExists('equipment_financial_transactions');
        Schema::dropIfExists('equipment_maintenance_records');
        Schema::dropIfExists('equipment_transfers');
        Schema::dropIfExists('equipment_incidents');
        Schema::dropIfExists('equipment_event_items');
        Schema::dropIfExists('equipment_events');
        Schema::dropIfExists('equipment_inspection_items');
        Schema::dropIfExists('equipment_inspections');
        Schema::dropIfExists('equipment_status_histories');
        Schema::dropIfExists('equipment_assets');
    }
};
