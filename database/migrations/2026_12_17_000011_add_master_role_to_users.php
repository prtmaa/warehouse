<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tambah peran "master": semua yang bisa dilakukan admin, ditambah kelola user.
 * Admin tetap bisa koreksi dan pembatalan, tetapi tidak bisa kelola user.
 *
 * Akun admin yang sudah ada dinaikkan menjadi master supaya selalu ada yang bisa membuka halaman user.
 * Setelah itu peran masing-masing akun bisa diatur dari halaman user.
 * Khusus MySQL (mengubah kolom enum).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('master','admin','staff','viewer') NOT NULL DEFAULT 'staff'");

        DB::table('users')->where('role', 'admin')->update(['role' => 'master']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'master')->update(['role' => 'admin']);

        DB::statement("ALTER TABLE users MODIFY role ENUM('admin','staff','viewer') NOT NULL DEFAULT 'staff'");
    }
};
