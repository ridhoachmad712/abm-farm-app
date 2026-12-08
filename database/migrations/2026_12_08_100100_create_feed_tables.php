<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feed_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->string('name');
            $table->string('category')->nullable();
            $table->string('unit', 10)->default('kg');
            $table->decimal('min_stock', 14, 3)->default(0);
            $table->decimal('safety_stock', 14, 3)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('feed_formulations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phase')->nullable();
            $table->unsignedSmallInteger('min_age_weeks')->nullable();
            $table->unsignedSmallInteger('max_age_weeks')->nullable();
            $table->decimal('grams_per_bird', 8, 2); // gram/ekor/hari
            $table->date('effective_date');
            $table->unsignedSmallInteger('version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('feed_formulation_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feed_formulation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feed_item_id')->constrained()->restrictOnDelete();
            $table->decimal('percentage', 7, 3);
            $table->timestamps();
            $table->unique(['feed_formulation_id', 'feed_item_id']);
        });

        Schema::create('feed_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->date('receipt_date');
            $table->date('invoice_date')->nullable();
            $table->string('invoice_number')->nullable();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('draft'); // draft|diposting|dibatalkan
            $table->decimal('total_amount', 16, 2)->default(0);
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('feed_receipt_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feed_receipt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feed_item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('extra_cost', 14, 2)->default(0); // ongkir dll, dibebankan ke batch
            $table->decimal('line_total', 16, 2)->default(0);
            $table->timestamps();
        });

        // Batch FIFO. Harga batch lama tidak pernah ditimpa.
        Schema::create('inventory_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_number', 40)->unique();
            $table->foreignId('feed_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('feed_receipt_line_id')->nullable()->constrained()->nullOnDelete();
            $table->date('received_date');
            $table->decimal('quantity_in', 14, 3);
            $table->decimal('quantity_remaining', 14, 3);
            $table->decimal('unit_cost', 16, 4);
            $table->string('status', 20)->default('aktif'); // aktif|habis|dibatalkan
            $table->timestamps();

            $table->index(['feed_item_id', 'status', 'received_date', 'id']);
        });

        Schema::create('feed_usages', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->date('usage_date');
            $table->foreignId('house_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('feed_formulation_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('population_snapshot')->nullable();
            $table->string('status', 20)->default('draft'); // draft|diposting|dibatalkan
            $table->decimal('total_cost', 16, 2)->default(0);
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('feed_usage_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feed_usage_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feed_item_id')->constrained()->restrictOnDelete();
            $table->decimal('target_quantity', 14, 3)->nullable();
            $table->decimal('actual_quantity', 14, 3);
            $table->decimal('total_cost', 16, 2)->default(0);
            $table->text('variance_note')->nullable();
            $table->timestamps();
        });

        Schema::create('feed_usage_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feed_usage_line_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_batch_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 16, 4);
            $table->decimal('cost', 16, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feed_usage_allocations');
        Schema::dropIfExists('feed_usage_lines');
        Schema::dropIfExists('feed_usages');
        Schema::dropIfExists('inventory_batches');
        Schema::dropIfExists('feed_receipt_lines');
        Schema::dropIfExists('feed_receipts');
        Schema::dropIfExists('feed_formulation_lines');
        Schema::dropIfExists('feed_formulations');
        Schema::dropIfExists('feed_items');
    }
};
