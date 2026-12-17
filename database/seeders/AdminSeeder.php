<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * php artisan db:seed --class=AdminSeeder
     *
     * Akun awal untuk login. GANTI email dan password sebelum dipakai di server.
     * Pakai DB::table supaya tidak terpengaruh cast "hashed" pada model User.
     */
    public function run(): void
    {
        DB::table("users")->updateOrInsert(
            ["email" => "admin@gudang.test"],
            [
                "name" => "Administrator",
                "password" => Hash::make("GantiPassword123"),
                "role" => "master",
                "is_active" => true,
                "created_at" => now(),
                "updated_at" => now(),
            ],
        );
    }
}
