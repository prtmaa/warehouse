<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Riwayat perpindahan per nomor seri (in / out / return / move)
    public function up(): void
    {
        Schema::create('serial_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('serial_id')->constrained('serials')->restrictOnDelete();
            $table->enum('action', ['in', 'out', 'return', 'move']);
            $table->date('trx_date');
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->restrictOnDelete();

            $table->string('from_cs')->nullable();
            $table->string('from_pid')->nullable();
            $table->string('to_cs')->nullable();
            $table->string('to_pid')->nullable();

            $table->unsignedInteger('karung')->default(0);
            $table->unsignedInteger('karung_before')->default(0);
            $table->unsignedInteger('karung_after')->default(0);

            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['serial_id', 'trx_date', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('serial_histories');
    }
};
