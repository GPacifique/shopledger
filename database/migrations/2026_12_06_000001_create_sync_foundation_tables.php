<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Offline-first sync foundation.
 *
 * Adds: devices, sync_batches, sync_operations (idempotency + audit),
 * sync_conflicts, sync_tombstones; and device/client-identity columns on the
 * tables that devices can create records in.
 *
 * Nothing here changes existing behaviour: every added column is nullable.
 */
return new class extends Migration
{
    /** Tables whose rows can be created offline and need a client UUID. */
    private const SYNCABLE = [
        'sale_items',
        'customers',
        'expenses',
        'stock_movements',
        'equipment_assets',
        'equipment_status_histories',
        'equipment_inspections',
        'equipment_events',
        'equipment_incidents',
        'equipment_transfers',
        'equipment_maintenance_records',
    ];

    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('uuid')->unique();                 // generated on the device
            $table->string('name');
            $table->string('platform', 60)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->unsignedBigInteger('access_token_id')->nullable(); // personal_access_tokens.id (Sanctum)
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['shop_id', 'revoked_at']);
        });

        Schema::create('sync_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('uuid')->unique();
            $table->enum('status', ['processing', 'completed', 'partial', 'failed'])->default('processing');
            $table->unsignedInteger('operations_count')->default(0);
            $table->unsignedInteger('applied_count')->default(0);
            $table->unsignedInteger('duplicate_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('conflict_count')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'created_at']);
        });

        // One row per operation a device ever sent. The unique operation_uuid is
        // the idempotency guard: resending the same operation returns the stored
        // result instead of applying it twice.
        Schema::create('sync_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sync_batch_id')->nullable()->constrained('sync_batches')->nullOnDelete();
            $table->uuid('operation_uuid')->unique();
            $table->unsignedBigInteger('sequence')->nullable();   // device-local order
            $table->string('entity_type', 60);                    // sale, expense, customer, ...
            $table->uuid('entity_uuid')->nullable();
            $table->string('action', 40);                         // create, adjust, report, ...
            $table->json('payload');
            $table->enum('status', ['applied', 'failed', 'conflict', 'rejected'])->default('failed');
            $table->json('result')->nullable();                   // returned verbatim on a duplicate send
            $table->string('error_code', 60)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('client_created_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'status']);
            $table->index(['device_id', 'sequence']);
            $table->index(['entity_type', 'entity_uuid']);
        });

        Schema::create('sync_conflicts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sync_operation_id')->nullable()->constrained('sync_operations')->nullOnDelete();
            $table->string('type', 60);                           // oversell, price_changed, product_unavailable, ...
            $table->string('entity_type', 60);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('details')->nullable();
            $table->enum('status', ['open', 'resolved', 'dismissed'])->default('open');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();
            $table->index(['shop_id', 'status', 'created_at']);
        });

        // Lets devices learn about deletions on tables that do not soft-delete.
        Schema::create('sync_tombstones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('entity_type', 60);
            $table->unsignedBigInteger('entity_id');
            $table->timestamp('deleted_at');
            $table->index(['shop_id', 'deleted_at']);
            $table->index(['shop_id', 'entity_type', 'entity_id']);
        });

        foreach (self::SYNCABLE as $name) {
            if (! Schema::hasTable($name)) {
                continue;
            }

            Schema::table($name, function (Blueprint $table) use ($name) {
                if (! Schema::hasColumn($name, 'client_uuid')) {
                    $table->uuid('client_uuid')->nullable()->unique();
                }
                if (! Schema::hasColumn($name, 'device_id')) {
                    $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
                }
                if (! Schema::hasColumn($name, 'client_created_at')) {
                    $table->timestamp('client_created_at')->nullable();
                }
            });
        }

        // sales already has a unique uuid, so it only needs device info and a
        // per-device local receipt number (never confused with EBM receipts).
        Schema::table('sales', function (Blueprint $table) {
            if (! Schema::hasColumn('sales', 'device_id')) {
                $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
            }
            if (! Schema::hasColumn('sales', 'client_created_at')) {
                $table->timestamp('client_created_at')->nullable();
            }
            if (! Schema::hasColumn('sales', 'local_receipt_no')) {
                $table->string('local_receipt_no', 40)->nullable();
                $table->unique(['device_id', 'local_receipt_no']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (Schema::hasColumn('sales', 'local_receipt_no')) {
                $table->dropUnique(['device_id', 'local_receipt_no']);
                $table->dropColumn('local_receipt_no');
            }
            if (Schema::hasColumn('sales', 'client_created_at')) {
                $table->dropColumn('client_created_at');
            }
            if (Schema::hasColumn('sales', 'device_id')) {
                $table->dropConstrainedForeignId('device_id');
            }
        });

        foreach (array_reverse(self::SYNCABLE) as $name) {
            if (! Schema::hasTable($name)) {
                continue;
            }

            Schema::table($name, function (Blueprint $table) use ($name) {
                if (Schema::hasColumn($name, 'client_created_at')) {
                    $table->dropColumn('client_created_at');
                }
                if (Schema::hasColumn($name, 'device_id')) {
                    $table->dropConstrainedForeignId('device_id');
                }
                if (Schema::hasColumn($name, 'client_uuid')) {
                    $table->dropUnique(['client_uuid']);
                    $table->dropColumn('client_uuid');
                }
            });
        }

        Schema::dropIfExists('sync_tombstones');
        Schema::dropIfExists('sync_conflicts');
        Schema::dropIfExists('sync_operations');
        Schema::dropIfExists('sync_batches');
        Schema::dropIfExists('devices');
    }
};
