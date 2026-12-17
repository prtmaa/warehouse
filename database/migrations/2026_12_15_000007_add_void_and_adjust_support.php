<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->timestamp('voided_at')->nullable()->after('source_id');
            $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->restrictOnDelete();
            $table->string('void_reason')->nullable()->after('voided_by');

            // Saat baris RETURN dibatalkan, tautan ke OUT dipindah ke sini (source_id dikosongkan)
            // supaya OUT itu bisa di-IN sisa lagi, tapi jejaknya tetap ada.
            $table->unsignedBigInteger('voided_source_id')->nullable()->after('void_reason');
        });

        Schema::table('serial_histories', function (Blueprint $table) {
            // Baris riwayat 'void' menunjuk kejadian yang dibatalkan
            $table->foreignId('reversal_of')->nullable()->after('transaction_id')
                ->constrained('serial_histories')->restrictOnDelete();
        });

        // MySQL: tambah jenis kejadian 'adjust' (koreksi) dan 'void' (pembatalan)
        DB::statement("ALTER TABLE serial_histories MODIFY action ENUM('in','out','return','move','adjust','void') NOT NULL");
    }

    public function down(): void
    {
        // Hapus dulu baris 'adjust'/'void' kalau ada, kalau tidak ALTER di bawah gagal
        DB::statement("ALTER TABLE serial_histories MODIFY action ENUM('in','out','return','move') NOT NULL");

        Schema::table('serial_histories', function (Blueprint $table) {
            $table->dropForeign(['reversal_of']);
            $table->dropColumn('reversal_of');
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropForeign(['voided_by']);
            $table->dropColumn(['voided_at', 'voided_by', 'void_reason', 'voided_source_id']);
        });
    }
};
