<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete(); // pembuka shift
            $table->timestamp('opened_at');
            $table->unsignedBigInteger('opening_cash');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('counted_cash')->nullable();
            $table->bigInteger('expected_cash')->nullable();
            $table->bigInteger('difference')->nullable(); // counted - expected
            $table->text('note')->nullable();
            // 1 selama terbuka, NULL setelah ditutup: UNIQUE menjamin satu shift terbuka per properti.
            $table->unsignedTinyInteger('open_flag')->nullable();
            $table->timestamps();

            $table->unique(['property_id', 'open_flag']);
            $table->index(['property_id', 'opened_at']);
        });

        // Setiap pergerakan kas dihitung di shift tempat terjadinya; void yang disetujui dihitung
        // terbalik di shift yang terbuka saat itu (void_shift_id), sehingga shift tertutup tidak berubah.
        $voidColumns = function (Blueprint $table): void {
            $table->timestamp('void_requested_at')->nullable();
            $table->foreignId('void_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('void_shift_id')->nullable()->constrained('shifts')->restrictOnDelete();
        };

        Schema::create('cash_expenses', function (Blueprint $table) use ($voidColumns) {
            $table->id();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->foreignId('shift_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('description');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $voidColumns($table);
            $table->timestamps();
        });

        Schema::create('cash_deposits', function (Blueprint $table) use ($voidColumns) {
            $table->id();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->foreignId('shift_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('method', 20); // tunai (diserahkan) | transfer
            $table->string('recipient', 100);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete(); // owner yang mengonfirmasi
            $table->timestamp('received_at')->nullable();
            $voidColumns($table);
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreign('shift_id')->references('id')->on('shifts')->restrictOnDelete();
            $table->foreignId('void_shift_id')->nullable()->after('voided_by')->constrained('shifts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('void_shift_id');
            $table->dropForeign(['shift_id']);
        });

        Schema::dropIfExists('cash_deposits');
        Schema::dropIfExists('cash_expenses');
        Schema::dropIfExists('shifts');
    }
};
