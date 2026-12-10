<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->foreignId('guest_id')->constrained()->restrictOnDelete();
            $table->string('source', 20);
            $table->string('ota_ref', 60)->nullable()->index();
            $table->string('status', 20)->default('tentatif');
            $table->unsignedTinyInteger('adults')->default(1);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['property_id', 'status']);
        });

        Schema::create('reservation_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->restrictOnDelete();
            // Denormalisasi dari reservations.property_id agar global scope dan kalender murah.
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedBigInteger('rate'); // Rupiah per malam
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['property_id', 'is_active', 'check_in', 'check_out'], 'rr_calendar_index');
            $table->index(['room_id', 'check_in', 'check_out']);
        });

        DB::statement('ALTER TABLE reservation_rooms ADD CONSTRAINT rr_dates_valid CHECK (check_out > check_in)');

        // Satu baris per kamar per malam. UNIQUE(room_id, night, active_flag) dengan
        // active_flag = 1 (aktif) atau NULL (batal/no-show; NULL tidak pernah bentrok di MySQL)
        // menggantikan exclusion constraint PostgreSQL.
        Schema::create('reservation_room_nights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->date('night');
            $table->unsignedTinyInteger('active_flag')->nullable();

            $table->unique(['room_id', 'night', 'active_flag'], 'rrn_room_night_active_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_room_nights');
        Schema::dropIfExists('reservation_rooms');
        Schema::dropIfExists('reservations');
    }
};
