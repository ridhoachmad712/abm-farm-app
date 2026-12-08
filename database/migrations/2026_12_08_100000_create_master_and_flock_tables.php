<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('houses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->unsignedInteger('capacity')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Siklus/batch pemeliharaan. Check-in membuat mutasi "masuk" otomatis.
        Schema::create('flock_cycles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('house_id')->constrained()->restrictOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('strain')->nullable();
            $table->date('hatch_date');
            $table->date('checkin_date');
            $table->unsignedInteger('initial_population');
            $table->decimal('price_per_bird', 14, 2)->nullable();
            $table->string('status', 20)->default('aktif'); // aktif | selesai
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Semua perubahan populasi: masuk, mati, afkir, pindah, keluar lain.
        Schema::create('flock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flock_cycle_id')->constrained()->restrictOnDelete();
            $table->date('movement_date');
            $table->string('type', 20); // masuk|mati|afkir|pindah_masuk|pindah_keluar|keluar_lain
            $table->unsignedInteger('quantity');
            $table->string('cause')->nullable();
            $table->foreignId('related_flock_cycle_id')->nullable()->constrained('flock_cycles')->nullOnDelete();
            $table->decimal('unit_price', 14, 2)->nullable();
            $table->string('buyer')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['flock_cycle_id', 'movement_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flock_movements');
        Schema::dropIfExists('flock_cycles');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('houses');
    }
};
