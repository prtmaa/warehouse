<?php

namespace App\Services\Warehouse;

use App\Models\AktivitasLog;

/**
 * Mencatat aksi yang menghapus atau menimpa data dan tidak punya jejak lain di database.
 * (Aksi stok seperti IN/OUT/MOVE/koreksi/void sudah tercatat di serial_histories.)
 *
 * Panggil di dalam DB::transaction yang sama dengan aksinya, supaya tidak ada aksi tanpa catatan
 * dan tidak ada catatan tanpa aksi.
 */
class Aktivitas
{
    /** Kode aksi => label di halaman Log Aktivitas. */
    public const AKSI = [
        "in.hapus_serial" => "Hapus nomor seri IN",
        "in.hapus_tanggal" => "Hapus tanggal IN kosong",
        "in.ubah_tanggal" => "Ubah tanggal IN",
        "out.ubah_draft" => "Ubah draft OUT",
        "out.hapus_serial_draft" => "Hapus nomor seri dari draft OUT",
        "out.hapus_draft" => "Hapus draft OUT",
        "sisa.batal_tuntas" => "Batal tuntas",
        "item.ubah" => "Ubah nama item",
        "item.hapus" => "Hapus item",
    ];

    public static function catat(
        string $aksi,
        string $ringkasan,
        ?string $objekTipe = null,
        int|string|null $objekId = null,
        array $data = [],
    ): void {
        AktivitasLog::create([
            "user_id" => auth()->id(),
            "aksi" => $aksi,
            "objek_tipe" => $objekTipe,
            "objek_id" => $objekId,
            "ringkasan" => mb_substr($ringkasan, 0, 255),
            "data" => $data ?: null,
            "ip_address" => request()->ip(),
        ]);
    }
}
