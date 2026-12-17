<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Kondisi TERKINI per nomor seri. Satu nomor seri = satu nama item.
    public function up(): void
    {
        Schema::create('serials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->string('serial_no')->unique();
            $table->string('cs')->nullable();   // kosong saat out
            $table->string('pid')->nullable();  // alamat rak, kosong saat out
            $table->unsignedInteger('karung')->default(0);
            $table->enum('status', ['in', 'out'])->default('in');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('cs');
            $table->index('pid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('serials');
    }
};
