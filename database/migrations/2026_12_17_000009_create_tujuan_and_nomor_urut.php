<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master tujuan (dipilih lewat Select2 di form OUT)
        Schema::create('tujuan', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // Penghitung nomor urut (dipakai nomor DO otomatis): satu baris per kunci, mis. "DO-202612"
        Schema::create('nomor_urut', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 50)->unique();
            $table->unsignedInteger('terakhir')->default(0);
            $table->timestamps();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('tujuan_id')->nullable()->after('parent_id')
                ->constrained('tujuan')->restrictOnDelete();
        });

        // Pindahkan tujuan lama (teks) ke master, lalu hubungkan lewat tujuan_id
        $lama = DB::table('transactions')
            ->whereNotNull('tujuan')
            ->where('tujuan', '!=', '')
            ->distinct()
            ->pluck('tujuan');

        foreach ($lama as $teks) {
            $nama = trim(preg_replace('/\s+/u', ' ', (string) $teks));

            if ($nama === '') {
                continue;
            }

            $id = DB::table('tujuan')->where('name', $nama)->value('id')
                ?? DB::table('tujuan')->insertGetId([
                    'name'       => $nama,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('transactions')->where('tujuan', $teks)->update(['tujuan_id' => $id]);
        }

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('tujuan');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('tujuan')->nullable()->after('parent_id');
        });

        DB::statement('UPDATE transactions t JOIN tujuan j ON j.id = t.tujuan_id SET t.tujuan = j.name');

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tujuan_id');
        });

        Schema::dropIfExists('nomor_urut');
        Schema::dropIfExists('tujuan');
    }
};
