<?php

namespace App\Services\Warehouse;

use App\Models\SerialHistory;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pembatalan (void) transaksi yang sudah diposting. Hanya admin (lihat Akses).
 *
 * - voidItem        : batalkan SATU nomor seri pada sebuah transaksi (paling praktis untuk salah input)
 * - voidTransaction : batalkan SEMUA nomor seri pada sebuah transaksi sekaligus (semua atau tidak sama sekali)
 *
 * Draft OUT tidak di-void; cukup dihapus lewat OutService::deleteDraft.
 */
class VoidService
{
    public function __construct(private SerialMovementService $movement) {}

    public function voidItem(
        TransactionItem $baris,
        string $reason,
    ): TransactionItem {
        Akses::pastikanBolehKoreksi();

        return DB::transaction(function () use ($baris, $reason) {
            $baris = TransactionItem::lockForUpdate()->findOrFail($baris->id);
            $trx = Transaction::lockForUpdate()->findOrFail(
                $baris->transaction_id,
            );

            $this->batalkanBaris($baris, $trx, $reason);
            $this->tutupHeaderBilaSemuaBatal($trx);

            return $baris->refresh();
        });
    }

    public function voidTransaction(
        Transaction $trx,
        string $reason,
    ): Transaction {
        Akses::pastikanBolehKoreksi();

        return DB::transaction(function () use ($trx, $reason) {
            $trx = Transaction::lockForUpdate()->findOrFail($trx->id);

            if ($trx->status !== "posted") {
                $this->fail(
                    "Hanya transaksi yang sudah diposting yang bisa dibatalkan. Draft OUT cukup dihapus.",
                );
            }

            if ($trx->voided_at) {
                $this->fail("Transaksi ini sudah dibatalkan.");
            }

            $barisBaris = $trx
                ->items()
                ->whereNull("voided_at")
                ->orderByDesc("id")
                ->lockForUpdate()
                ->get();

            if ($barisBaris->isEmpty()) {
                $this->fail(
                    "Tidak ada nomor seri yang bisa dibatalkan pada transaksi ini.",
                );
            }

            foreach ($barisBaris as $baris) {
                $this->batalkanBaris($baris, $trx, $reason);
            }

            $this->tutupHeaderBilaSemuaBatal($trx, true);

            return $trx->refresh();
        });
    }

    private function batalkanBaris(
        TransactionItem $baris,
        Transaction $trx,
        string $reason,
    ): void {
        if ($trx->status !== "posted") {
            $this->fail(
                "Hanya transaksi yang sudah diposting yang bisa dibatalkan.",
            );
        }

        if ($baris->voided_at) {
            $this->fail("Baris ini sudah dibatalkan.");
        }

        // Kejadian riwayat milik baris ini (yang belum dibatalkan)
        $asli = SerialHistory::where("transaction_id", $baris->transaction_id)
            ->where("serial_id", $baris->serial_id)
            ->whereIn("action", ["in", "out", "return", "move"])
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from("serial_histories as v")
                    ->whereColumn("v.reversal_of", "serial_histories.id");
            })
            ->orderByDesc("id")
            ->first();

        if (!$asli) {
            $this->fail(
                "Riwayat untuk baris ini tidak ditemukan atau sudah dibatalkan.",
            );
        }

        // Mengembalikan kondisi nomor seri + menulis riwayat 'void'
        $this->movement->reverse($asli, $reason);

        $ubah = [
            "voided_at" => now(),
            "voided_by" => auth()->id(),
            "void_reason" => trim($reason),
        ];

        // Baris RETURN: lepaskan tautan ke OUT supaya OUT itu bisa di-IN sisa lagi
        if ($baris->source_id) {
            $ubah["voided_source_id"] = $baris->source_id;
            $ubah["source_id"] = null;
        }

        $baris->update($ubah);
    }

    /**
     * Header ditutup kalau semua barisnya sudah dibatalkan.
     * Pengecualian: tanggal IN tetap terbuka kalau yang dibatalkan hanya baris-barisnya
     * (supaya user bisa langsung input ulang di tanggal yang sama); ditutup hanya kalau $paksa.
     * Nomor DO pada header yang ditutup diberi akhiran supaya nomor itu bisa dipakai lagi.
     */
    private function tutupHeaderBilaSemuaBatal(
        Transaction $trx,
        bool $paksa = false,
    ): void {
        if ($trx->voided_at) {
            return;
        }

        if ($trx->type === "in" && !$paksa) {
            return;
        }

        if (!$trx->items()->whereNull("voided_at")->exists()) {
            $trx->update([
                "voided_at" => now(),
                "voided_by" => auth()->id(),
                "do_no" => $trx->do_no
                    ? $trx->do_no . "~batal" . $trx->id
                    : null,
            ]);
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(["alasan" => $message]);
    }
}
