<?php

namespace App\Http\Controllers;

use App\Models\Serial;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\Warehouse\Akses;
use App\Services\Warehouse\SerialMovementService;
use App\Services\Warehouse\VoidService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KoreksiController extends Controller
{
    public function __construct(
        private VoidService $void,
        private SerialMovementService $movement,
    ) {}

    /** Batalkan satu nomor seri pada sebuah transaksi. */
    public function voidItem(Request $request, TransactionItem $baris)
    {
        $data = $request->validate(
            ["alasan" => "required|string|max:255"],
            ["alasan.required" => "Alasan pembatalan wajib diisi."],
        );

        $this->void->voidItem($baris, $data["alasan"]);

        return response()->json("Nomor seri berhasil dibatalkan", 200);
    }

    /** Batalkan seluruh transaksi (semua nomor seri di dalamnya). */
    public function voidTransaction(Request $request, Transaction $transaction)
    {
        $data = $request->validate(
            ["alasan" => "required|string|max:255"],
            ["alasan.required" => "Alasan pembatalan wajib diisi."],
        );

        $this->void->voidTransaction($transaction, $data["alasan"]);

        return response()->json("Transaksi berhasil dibatalkan", 200);
    }

    /** Koreksi karung / CS / PID (mis. hasil stok opname). */
    public function adjust(Request $request, Serial $serial)
    {
        Akses::pastikanBolehKoreksi();

        $data = $request->validate(
            [
                "cs" => "nullable|string|max:100",
                "pid" => "nullable|string|max:100",
                "karung" => "nullable|integer|min:1",
                "alasan" => "required|string|max:255",
            ],
            [
                "karung.integer" => "Jumlah karung harus berupa angka.",
                "karung.min" => "Jumlah karung minimal 1.",
                "alasan.required" => "Alasan koreksi wajib diisi.",
            ],
        );

        DB::transaction(function () use ($serial, $data) {
            $serial = Serial::lockForUpdate()->findOrFail($serial->id);

            $this->movement->adjust(
                $serial,
                now()->toDateString(),
                [
                    "cs" => $data["cs"] ?? null,
                    "pid" => $data["pid"] ?? null,
                    "karung" => $data["karung"] ?? null,
                ],
                $data["alasan"],
            );
        });

        return response()->json("Koreksi berhasil disimpan", 200);
    }
}
