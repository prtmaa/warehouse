<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Daftar nomor seri dalam satu input. Nama item tidak disalin (ikut serial -> item).
    public function up(): void
    {
        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('serial_id')->constrained('serials')->restrictOnDelete();

            // Snapshot saat transaksi
            $table->string('cs')->nullable();
            $table->string('pid')->nullable();
            $table->unsignedInteger('karung')->default(0);

            // Khusus baris RETURN: menunjuk baris OUT asal.
            // UNIQUE: satu baris OUT hanya boleh dikembalikan satu kali (sisa kembali sekaligus).
            $table->foreignId('source_id')->nullable()->unique()->constrained('transaction_items')->restrictOnDelete();

            $table->timestamps();

            $table->index('serial_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_items');
    }
};
