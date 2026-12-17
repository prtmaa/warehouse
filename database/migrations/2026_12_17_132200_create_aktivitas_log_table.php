<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create("aktivitas_log", function (Blueprint $table) {
            $table->id();

            // pelaku; tidak diwajibkan ada supaya log tetap utuh walau akun dihapus
            $table
                ->foreignId("user_id")
                ->nullable()
                ->constrained("users")
                ->nullOnDelete();

            $table->string("aksi", 50); // mis. in.hapus_serial
            $table->string("objek_tipe", 50)->nullable(); // transaksi, item, transaction_item
            $table->unsignedBigInteger("objek_id")->nullable(); // tanpa foreign key: objeknya bisa sudah dihapus
            $table->string("ringkasan", 255); // kalimat singkat yang bisa dibaca orang
            $table->json("data")->nullable(); // data sebelum/sesudah
            $table->string("ip_address", 45)->nullable();
            $table->timestamp("created_at")->useCurrent();

            $table->index(["aksi", "created_at"]);
            $table->index(["user_id", "created_at"]);
            $table->index(["objek_tipe", "objek_id"]);
            $table->index("created_at");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("aktivitas_log");
    }
};
