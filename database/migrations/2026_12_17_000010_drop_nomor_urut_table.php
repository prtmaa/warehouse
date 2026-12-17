<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor DO otomatis tidak lagi memakai tabel penghitung (sistem dipakai satu orang).
 * Aman dijalankan walaupun tabel nomor_urut tidak pernah dibuat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('nomor_urut');
    }

    public function down(): void
    {
        Schema::create('nomor_urut', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 50)->unique();
            $table->unsignedInteger('terakhir')->default(0);
            $table->timestamps();
        });
    }
};
