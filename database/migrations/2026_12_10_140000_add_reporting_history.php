<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Riwayat kamar perbaikan: laporan tanggal lampau tidak berubah ketika status kamar diubah hari ini.
        Schema::create('room_repair_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->date('started_on');
            $table->date('ended_on')->nullable(); // eksklusif; null = masih perbaikan

            $table->index(['property_id', 'started_on']);
        });

        // Tarif pajak/service dikunci saat check-in agar folio dan laporan lama tidak ikut berubah.
        Schema::table('reservations', function (Blueprint $table) {
            $table->decimal('tax_percent', 5, 2)->nullable()->after('checked_out_at');
            $table->decimal('service_percent', 5, 2)->nullable()->after('tax_percent');
            $table->boolean('price_includes_tax')->nullable()->after('service_percent');
        });

        DB::statement(
            'INSERT INTO room_repair_periods (property_id, room_id, started_on)
             SELECT property_id, id, ? FROM rooms WHERE status = ?',
            [now()->toDateString(), 'perbaikan'],
        );

        DB::statement(
            'UPDATE reservations r JOIN properties p ON p.id = r.property_id
             SET r.tax_percent = p.tax_percent, r.service_percent = p.service_percent, r.price_includes_tax = p.price_includes_tax
             WHERE r.checked_in_at IS NOT NULL',
        );
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn(['tax_percent', 'service_percent', 'price_includes_tax']);
        });

        Schema::dropIfExists('room_repair_periods');
    }
};
