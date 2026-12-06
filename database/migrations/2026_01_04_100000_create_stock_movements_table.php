<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->enum('type', ['purchase', 'sale', 'adjustment', 'return', 'damage', 'transfer_in', 'transfer_out']);
            $table->decimal('quantity', 10, 2); // positive for in, negative for out
            $table->decimal('quantity_change', 10, 2)->nullable(); // cost per unit for purchases or adjustments
            $table->decimal('stock_before', 10, 2)->nullable();
            $table->decimal('stock_after', 10, 2);
             $table->decimal('quantity_after',10,2);
            $table->string('reference_type')->nullable(); // 'App\Models\Sale', 'App\Models\Purchase', etc.
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
        $table->text('note')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['shop_id', 'product_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        // Add low stock threshold to products
        Schema::table('products', function (Blueprint $table) {
            $table->integer('low_stock_threshold')->default(10)->after('stock');
            $table->boolean('track_stock')->default(true)->after('low_stock_threshold');
        });

        // Create stock alerts table
        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained('shops')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->enum('alert_type', ['low_stock', 'out_of_stock', 'overstock']);
            $table->integer('current_stock');
            $table->integer('threshold');
            $table->boolean('is_resolved')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->index(['shop_id', 'is_resolved', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');
        Schema::dropIfExists('stock_movements');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['low_stock_threshold', 'track_stock']);
        });
    }
};
