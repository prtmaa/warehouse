<?php

namespace App\Services\Warehouse;

use App\Models\Serial;
use App\Models\SerialHistory;
use App\Models\TransactionItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * HAPUS baris IN yang salah ketik (tanpa jejak di database, supaya tidak jadi sampah).
 *
 * Syarat: baris itu kejadian TERAKHIR nomor serinya (belum ada MOVE/OUT/koreksi sesudahnya),
 * nomor seri tidak sedang ada di draft OUT, dan pemakai berhak (lihat Akses::bolehHapusIn).
 * Setiap penghapusan dicatat di log aplikasi (storage/logs).
 *
 * Beda dengan VoidService: void meninggalkan jejak, dipakai untuk OUT / IN sisa / MOVE.
 */
class HapusService
{
    /**
     * Alasan baris tidak bisa dihapus, atau null kalau boleh. Tidak melempar error (dipakai tampilan).
     */
    public function alasanTidakBisa(TransactionItem $baris): ?string
    {
        $trx = $baris->transaction;

        if (
            !$trx ||
            $trx->type !== "in" ||
            $trx->status !== "posted" ||
            $trx->voided_at ||
            $baris->voided_at
        ) {
            return "Hanya nomor seri IN yang masih berlaku yang bisa dihapus.";
        }

        $asli = $this->riwayatIn($baris);

        if (!$asli) {
            return "Riwayat IN untuk baris ini tidak ditemukan.";
        }

        if (!Akses::bolehHapusIn($asli)) {
            return Akses::PESAN_HAPUS_IN;
        }

        $adaSesudahnya = SerialHistory::where("serial_id", $baris->serial_id)
            ->where("id", ">", $asli->id)
            ->exists();

        if ($adaSesudahnya) {
            return "Sudah diproses (ada MOVE, OUT, atau koreksi sesudahnya).";
        }

        $diDraft = TransactionItem::where("serial_id", $baris->serial_id)
            ->whereHas("transaction", function ($q) {
                $q->where("type", "out")
                    ->where("status", "draft")
                    ->whereNull("voided_at");
            })
            ->exists();

        if ($diDraft) {
            return "Nomor seri ini sudah masuk draft OUT.";
        }

        $serial = Serial::find($baris->serial_id);

        if (
            !$serial ||
            $serial->status !== "in" ||
            $serial->cs !== $asli->to_cs ||
            $serial->pid !== $asli->to_pid ||
            (int) $serial->karung !== (int) $asli->karung_after
        ) {
            return "Kondisi nomor seri tidak sesuai riwayatnya (kemungkinan data diubah manual). Periksa dulu.";
        }

        return null;
    }

    public function hapusBarisIn(TransactionItem $baris): void
    {
        DB::transaction(function () use ($baris) {
            $baris = TransactionItem::lockForUpdate()->findOrFail($baris->id);
            $serial = Serial::lockForUpdate()->findOrFail($baris->serial_id);

            $asli = $this->riwayatIn($baris);

            if (!$asli) {
                $this->fail("Riwayat IN untuk baris ini tidak ditemukan.");
            }

            abort_unless(
                Akses::bolehHapusIn($asli),
                403,
                Akses::PESAN_HAPUS_IN,
            );

            $alasan = $this->alasanTidakBisa($baris);

            if ($alasan !== null) {
                $this->fail($alasan);
            }

            // Nomor seri baru yang hanya punya IN ini ikut dihapus; kalau punya jejak lain, dikembalikan saja.
            $punyaRiwayatLain = SerialHistory::where("serial_id", $serial->id)
                ->where("id", "!=", $asli->id)
                ->exists();
            $punyaBarisLain = TransactionItem::where("serial_id", $serial->id)
                ->where("id", "!=", $baris->id)
                ->exists();

            $catatan = [
                "oleh_id" => auth()->id(),
                "oleh" => auth()->user()->name ?? null,
                "serial_no" => $serial->serial_no,
                "item_id" => $serial->item_id,
                "cs" => $asli->to_cs,
                "pid" => $asli->to_pid,
                "karung" => (int) $asli->karung_after,
                "transaksi" => $baris->transaction_id,
                "serial_dihapus" => !$punyaRiwayatLain && !$punyaBarisLain,
            ];

            $namaItem = $serial->item->name ?? "-";
            $tanggal = $baris->transaction?->trx_date?->format("d-m-Y") ?? "-";

            $asli->delete();
            $baris->delete();

            if (!$punyaRiwayatLain && !$punyaBarisLain) {
                $serial->delete();
            } else {
                $serial->update([
                    "cs" => $asli->from_cs,
                    "pid" => $asli->from_pid,
                    "karung" => (int) $asli->karung_before,
                    "status" => "out",
                ]);
            }

            Aktivitas::catat(
                "in.hapus_serial",
                "Hapus nomor seri {$catatan["serial_no"]} ({$namaItem}) dari IN tanggal {$tanggal}",
                "transaksi",
                $baris->transaction_id,
                $catatan + ["item" => $namaItem, "tanggal" => $tanggal],
            );
        });
    }

    /** Riwayat 'in' milik baris ini yang belum dibatalkan. */
    private function riwayatIn(TransactionItem $baris): ?SerialHistory
    {
        return SerialHistory::where("transaction_id", $baris->transaction_id)
            ->where("serial_id", $baris->serial_id)
            ->where("action", "in")
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from("serial_histories as v")
                    ->whereColumn("v.reversal_of", "serial_histories.id");
            })
            ->orderByDesc("id")
            ->first();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(["baris" => $message]);
    }
}
