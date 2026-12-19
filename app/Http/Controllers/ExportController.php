<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\Warehouse\LaporanExcel;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Export Excel (hanya membaca, semua peran yang login boleh). */
class ExportController extends Controller
{
    public function __construct(private LaporanExcel $laporan) {}

    /** Cari IN pada tanggal yang dipilih, balas alamat unduhnya (dipakai kotak tanggal di halaman IN). */
    public function cekIn(Request $request)
    {
        $data = $request->validate(["tanggal" => "required|date"]);

        $in = Transaction::where("type", "in")->where("trx_date", $data["tanggal"])->first();

        if (!$in) {
            throw ValidationException::withMessages(["tanggal" => "Belum ada IN pada tanggal itu."]);
        }

        return response()->json(["url" => route("export.in", $in->id)]);
    }

    /** IN satu tanggal: satu sheet per user yang menginput. */
    public function in(Transaction $transaction)
    {
        abort_unless($transaction->type === "in", 404);

        return $this->laporan->unduh(
            $this->laporan->inHarian($transaction),
            "IN_" . $transaction->trx_date->format("Y-m-d") . ".xlsx",
        );
    }

    /** OUT satu DO. */
    public function out(Transaction $transaction)
    {
        abort_unless($transaction->type === "out", 404);

        $nomor = preg_replace("/~batal\d+$/", "", (string) $transaction->do_no);

        return $this->laporan->unduh($this->laporan->outPerDo($transaction), "OUT_" . $nomor . ".xlsx");
    }
}
