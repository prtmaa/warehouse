<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            // Khusus baris OUT: ditandai "tuntas" = tidak ada sisa yang akan di-IN kembali.
            $table->timestamp('settled_at')->nullable()->after('voided_source_id');
            $table->foreignId('settled_by')->nullable()->after('settled_at')
                ->constrained('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropForeign(['settled_by']);
            $table->dropColumn(['settled_at', 'settled_by']);
        });
    }
};
