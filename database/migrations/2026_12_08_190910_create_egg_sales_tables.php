<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Riwayat harga jual per rak. Harga lama tidak ditimpa; yang berlaku = tanggal efektif terbaru.
        Schema::create('egg_prices', function (Blueprint $table) {
            $table->id();
            $table->string('grade', 10);
            $table->decimal('price_per_tray', 14, 2);
            $table->date('effective_date');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['grade', 'effective_date']);
        });

        Schema::create('egg_sales', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->date('sale_date');
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('draft'); // draft|diposting|dibatalkan
            $table->decimal('subtotal', 16, 2)->default(0);
            $table->decimal('discount', 16, 2)->default(0);
            $table->decimal('total', 16, 2)->default(0);
            $table->decimal('amount_paid', 16, 2)->default(0);
            // Pembayaran saat transaksi; dicatat sebagai pembayaran pertama ketika diposting.
            $table->decimal('initial_payment', 16, 2)->default(0);
            $table->string('initial_payment_method', 20)->default('tunai'); // tunai|transfer
            $table->date('due_date')->nullable();
            $table->string('delivery_status', 20)->default('belum'); // belum|diserahkan
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'sale_date']);
        });

        // Harga per rak disalin ke baris sebagai snapshot saat transaksi.
        Schema::create('egg_sale_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('egg_sale_id')->constrained()->cascadeOnDelete();
            $table->string('grade', 10);
            $table->unsignedInteger('quantity'); // butir
            $table->decimal('price_per_tray', 14, 2);
            $table->decimal('line_total', 16, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('egg_sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('egg_sale_id')->constrained()->restrictOnDelete();
            $table->date('paid_date');
            $table->decimal('amount', 16, 2);
            $table->string('method', 20)->default('tunai'); // tunai|transfer
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('egg_movements', function (Blueprint $table) {
            $table->foreignId('egg_sale_id')->nullable()->after('egg_production_id')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('egg_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('egg_sale_id');
        });
        Schema::dropIfExists('egg_sale_payments');
        Schema::dropIfExists('egg_sale_lines');
        Schema::dropIfExists('egg_sales');
        Schema::dropIfExists('egg_prices');
        Schema::dropIfExists('customers');
    }
};
