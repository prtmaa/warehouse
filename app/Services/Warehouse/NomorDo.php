<?php

namespace App\Services\Warehouse;

use App\Models\Transaction;
use Carbon\CarbonInterface;

/**
 * Nomor DO otomatis: DO-{tahun}{bulan}-{urutan 4 digit}, urutan mengulang tiap bulan.
 * Contoh: DO-202612-0001. Bulan mengikuti tanggal OUT (bukan tanggal input).
 *
 * Nomor berikutnya = nomor terbesar yang ada di bulan itu + 1 (termasuk DO yang sudah dibatalkan,
 * jadi nomornya tidak dipakai ulang). Draft yang dihapus paling akhir membuat nomornya terpakai lagi,
 * jadi urutan jarang bolong.
 *
 * Tidak memakai penguncian karena sistem dipakai satu orang. Kolom do_no tetap unik di database,
 * jadi kalau tetap bentrok (misalnya klik ganda) tidak ada nomor kembar: OutService mengulang pembuatan nomor.
 *
 * Ubah format di satu tempat ini kalau perlu (awalan "DO-", panjang urutan).
 */
class NomorDo
{
    public static function berikutnya(CarbonInterface $tanggal): string
    {
        $awalan = "DO-" . $tanggal->format("Ym") . "-";

        // angka urutan = isi setelah awalan, tanpa akhiran "~batal{id}" milik DO yang dibatalkan
        $terbesar = Transaction::where("do_no", "like", $awalan . "%")
            ->selectRaw(
                "MAX(CAST(SUBSTRING_INDEX(SUBSTRING(do_no, ?), '~', 1) AS UNSIGNED)) AS terbesar",
                [strlen($awalan) + 1],
            )
            ->value("terbesar");

        return sprintf("%s%04d", $awalan, ((int) $terbesar) + 1);
    }
}
