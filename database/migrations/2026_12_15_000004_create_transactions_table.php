<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Header satu kali input (tanggal + tipe)
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->date('trx_date');
            $table->enum('type', ['in', 'out', 'return', 'move']);
            $table->foreignId('parent_id')->nullable()->constrained('transactions')->restrictOnDelete();

            // Khusus OUT: dibuat dulu sebagai draft, nomor seri diisi menyusul
            $table->string('tujuan')->nullable();
            $table->string('do_no')->nullable()->unique(); // nomor DO (delivery order)
            $table->enum('status', ['draft', 'posted'])->default('posted'); // OUT mulai dari draft
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->restrictOnDelete();

            $table->text('notes')->nullable();

            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('voided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'trx_date']);
            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
