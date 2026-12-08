<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Laporan produksi telur harian per kandang. Semua jumlah dalam butir.
        Schema::create('egg_productions', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->date('production_date');
            $table->foreignId('house_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('population_snapshot')->nullable();
            $table->unsignedInteger('grade_a')->default(0);
            $table->unsignedInteger('grade_b')->default(0);
            $table->unsignedInteger('grade_c')->default(0);
            $table->unsignedInteger('cracked')->default(0);
            $table->string('status', 20)->default('draft'); // draft|diposting|dibatalkan
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['production_date', 'house_id']);
        });

        // Buku stok telur: setiap perubahan stok satu baris, jumlah bertanda (+ masuk, - keluar).
        Schema::create('egg_movements', function (Blueprint $table) {
            $table->id();
            $table->date('movement_date');
            $table->string('grade', 10); // a|b|c|pecah
            $table->string('type', 30);
            $table->integer('quantity');
            $table->foreignId('egg_production_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['grade', 'movement_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('egg_movements');
        Schema::dropIfExists('egg_productions');
    }
};
