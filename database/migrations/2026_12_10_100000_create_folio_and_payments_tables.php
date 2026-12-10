<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            // Batas diskon (persen dari tagihan sebelum diskon) yang boleh diberikan resepsionis tanpa persetujuan owner.
            $table->decimal('discount_limit_percent', 5, 2)->default(5)->after('price_includes_tax');
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->timestamp('checked_in_at')->nullable()->after('notes');
            $table->timestamp('checked_out_at')->nullable()->after('checked_in_at');
            $table->timestamp('checkout_requested_at')->nullable()->after('checked_out_at');
            $table->foreignId('checkout_requested_by')->nullable()->after('checkout_requested_at')->constrained('users')->nullOnDelete();
            // Sisa tagihan yang dicatat sebagai piutang saat check-out belum lunas (disetujui owner).
            $table->unsignedBigInteger('receivable_amount')->default(0)->after('checkout_requested_by');
            $table->foreignId('receivable_approved_by')->nullable()->after('receivable_amount')->constrained('users')->nullOnDelete();
        });

        Schema::create('folio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->foreignId('reservation_id')->constrained()->restrictOnDelete();
            $table->foreignId('reservation_room_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 20); // kamar | tambahan | diskon
            $table->string('description');
            $table->date('service_date')->nullable(); // malam yang ditagih (biaya kamar)
            $table->unsignedBigInteger('amount'); // selalu positif; diskon mengurangi tagihan
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // Diskon di atas batas menunggu persetujuan owner (approved_at null).
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();

            // Koreksi hanya lewat void dengan alasan; resepsionis meminta, owner menyetujui.
            $table->timestamp('void_requested_at')->nullable();
            $table->foreignId('void_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['reservation_id', 'type']);
            $table->unique(['reservation_room_id', 'service_date']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->foreignId('reservation_id')->constrained()->restrictOnDelete();
            // Diisi dan diwajibkan pada M4 (shift kasir); belum ada FK karena tabel shifts belum ada.
            $table->unsignedBigInteger('shift_id')->nullable()->index();
            $table->string('method', 20); // tunai | transfer | qris | kartu | ota_prepaid
            $table->unsignedBigInteger('amount');
            $table->string('bank', 60)->nullable();
            $table->string('proof_path')->nullable();
            $table->unsignedInteger('receipt_no');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('void_requested_at')->nullable();
            $table->foreignId('void_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['property_id', 'receipt_no']);
            $table->index('reservation_id');
        });

        Schema::create('receipt_sequences', function (Blueprint $table) {
            $table->foreignId('property_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('last_number')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_sequences');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('folio_items');

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('receivable_approved_by');
            $table->dropConstrainedForeignId('checkout_requested_by');
            $table->dropColumn(['checked_in_at', 'checked_out_at', 'checkout_requested_at', 'receivable_amount']);
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('discount_limit_percent');
        });
    }
};
