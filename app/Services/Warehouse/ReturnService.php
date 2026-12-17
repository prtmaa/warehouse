<?php

namespace App\Services\Warehouse;

use App\Models\Serial;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * IN sisa: dimulai dari sebuah OUT. Pilih OUT -> pilih nomor seri di OUT itu -> isi karung sisa, CS, PID.
 *
 * - Satu baris OUT hanya bisa dikembalikan satu kali (kecuali return-nya dibatalkan).
 * - CS/PID diisi user (tidak otomatis ke lokasi asal).
 * - Karung terpakai = karung OUT - karung yang dikembalikan.
 * - Header RETURN dibuat otomatis per (OUT, tanggal) dan dipakai ulang.
 */
class ReturnService
{
    public function __construct(private SerialMovementService $movement) {}

    /** Baris OUT yang belum dikembalikan (untuk ditampilkan di form IN sisa). */
    public function pending(Transaction $out): Collection
    {
        return $out
            ->items()
            ->whereNull("transaction_items.voided_at")
            ->whereNull("transaction_items.settled_at")
            ->whereDoesntHave("returnItem")
            ->with("serial.item")
            ->get();
    }

    /**
     * @param array $data ['trx_date','out_item_id','karung','cs','pid','notes'?]
     */
    public function addSisa(Transaction $out, array $data): Transaction
    {
        return DB::transaction(function () use ($out, $data) {
            $out = Transaction::lockForUpdate()->findOrFail($out->id);

            if (
                $out->type !== "out" ||
                $out->status !== "posted" ||
                $out->voided_at
            ) {
                $this->fail("OUT belum diposting atau sudah dibatalkan.");
            }

            $row = TransactionItem::with("serial")
                ->where("transaction_id", $out->id)
                ->lockForUpdate()
                ->find($data["out_item_id"] ?? 0);

            if (!$row) {
                $this->fail("Nomor seri tidak ada di OUT ini.");
            }

            if ($row->voided_at) {
                $this->fail(
                    "Baris OUT {$row->serial->serial_no} sudah dibatalkan.",
                );
            }

            if ($row->returnItem()->exists()) {
                $this->fail(
                    "Sisa {$row->serial->serial_no} sudah pernah di-IN.",
                );
            }

            if ($row->settled_at) {
                $this->fail(
                    "{$row->serial->serial_no} sudah ditandai tuntas (tidak ada sisa). Admin perlu membatalkan tuntas dulu.",
                );
            }

            $karung = (int) ($data["karung"] ?? 0);
            if ($karung < 1 || $karung > $row->karung) {
                $this->fail(
                    "Karung sisa {$row->serial->serial_no} harus 1 sampai {$row->karung}.",
                );
            }

            $cs = Lokasi::rapikan($data["cs"] ?? "");
            $pid = Lokasi::rapikan($data["pid"] ?? "");

            // Header RETURN per (OUT, tanggal) yang masih berlaku
            $trx = Transaction::where("type", "return")
                ->where("parent_id", $out->id)
                ->whereDate("trx_date", $data["trx_date"])
                ->whereNull("voided_at")
                ->first();

            if (!$trx) {
                $trx = Transaction::create([
                    "trx_date" => $data["trx_date"],
                    "type" => "return",
                    "status" => "posted",
                    "parent_id" => $out->id,
                    "posted_at" => now(),
                    "posted_by" => auth()->id(),
                    "notes" => $data["notes"] ?? null,
                    "created_by" => auth()->id(),
                ]);
            }

            $serial = Serial::lockForUpdate()->findOrFail($row->serial_id);

            $trx->items()->create([
                "serial_id" => $serial->id,
                "cs" => $cs,
                "pid" => $pid,
                "karung" => $karung,
                "source_id" => $row->id,
            ]);

            $this->movement->record($serial, "return", $trx->trx_date, $trx, [
                "cs" => $cs,
                "pid" => $pid,
                "karung" => $karung,
            ]);

            return $trx->load("items.serial.item");
        });
    }

    /** Tandai baris OUT tuntas: tidak ada sisa yang akan di-IN kembali. Tidak mengubah stok. */
    public function tandaiTuntas(TransactionItem $row): TransactionItem
    {
        return DB::transaction(function () use ($row) {
            $row = TransactionItem::with(["transaction", "serial"])
                ->lockForUpdate()
                ->findOrFail($row->id);
            $out = $row->transaction;

            if (
                !$out ||
                $out->type !== "out" ||
                $out->status !== "posted" ||
                $out->voided_at ||
                $row->voided_at
            ) {
                $this->fail(
                    "Hanya baris dari OUT yang sudah diposting dan masih berlaku yang bisa ditandai tuntas.",
                );
            }

            if ($row->returnItem()->exists()) {
                $this->fail(
                    "Sisa {$row->serial->serial_no} sudah di-IN, tidak perlu ditandai tuntas.",
                );
            }

            if ($row->settled_at) {
                $this->fail("{$row->serial->serial_no} sudah ditandai tuntas.");
            }

            $row->update(["settled_at" => now(), "settled_by" => auth()->id()]);

            return $row;
        });
    }

    /** Tandai tuntas semua nomor seri pada satu DO yang masih menunggu. Mengembalikan jumlahnya. */
    public function tuntasSemua(Transaction $out): int
    {
        return DB::transaction(function () use ($out) {
            $out = Transaction::lockForUpdate()->findOrFail($out->id);

            if (
                $out->type !== "out" ||
                $out->status !== "posted" ||
                $out->voided_at
            ) {
                $this->fail("OUT belum diposting atau sudah dibatalkan.");
            }

            $rows = $out
                ->items()
                ->whereNull("voided_at")
                ->whereNull("settled_at")
                ->whereDoesntHave("returnItem")
                ->lockForUpdate()
                ->get();

            if ($rows->isEmpty()) {
                $this->fail("Tidak ada nomor seri yang menunggu pada DO ini.");
            }

            foreach ($rows as $row) {
                $row->update([
                    "settled_at" => now(),
                    "settled_by" => auth()->id(),
                ]);
            }

            return $rows->count();
        });
    }

    /** Batalkan tanda tuntas (hanya admin) supaya sisanya bisa di-IN. */
    public function batalTuntas(TransactionItem $row): TransactionItem
    {
        Akses::pastikanBolehKoreksi();

        return DB::transaction(function () use ($row) {
            $row = TransactionItem::with("serial")
                ->lockForUpdate()
                ->findOrFail($row->id);

            if (!$row->settled_at) {
                $this->fail(
                    "{$row->serial->serial_no} tidak berstatus tuntas.",
                );
            }

            $tuntasPada = $row->settled_at ? (string) $row->settled_at : null;
            $tuntasOleh = $row->settled_by;

            $row->update(["settled_at" => null, "settled_by" => null]);

            Aktivitas::catat(
                "sisa.batal_tuntas",
                "Batal tuntas {$row->serial->serial_no}",
                "transaction_item",
                $row->id,
                [
                    "serial_no" => $row->serial->serial_no,
                    "tuntas_pada" => $tuntasPada,
                    "tuntas_oleh_id" => $tuntasOleh,
                ],
            );

            return $row;
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(["out_item_id" => $message]);
    }
}
