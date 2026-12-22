<?php

namespace App\Services\Warehouse;

use App\Models\Item;
use App\Models\Serial;
use App\Models\SerialHistory;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * IN baru: buka tanggal -> pilih item + input nomor seri satu per satu.
 * Setiap nomor seri langsung diproses (stok dan riwayat langsung berubah).
 */
class InService
{
    public function __construct(private SerialMovementService $movement) {}

    /**
     * Buka tanggal. Kalau tanggal itu sudah punya header IN yang masih berlaku, header itu dipakai lagi.
     */
    public function openDate(string $date, ?string $notes = null): Transaction
    {
        $ada = Transaction::where("type", "in")
            ->whereDate("trx_date", $date)
            ->whereNull("voided_at")
            ->first();

        if ($ada) {
            return $ada;
        }

        return Transaction::create([
            "trx_date" => $date,
            "type" => "in",
            "status" => "posted",
            "posted_at" => now(),
            "posted_by" => auth()->id(),
            "notes" => $notes,
            "created_by" => auth()->id(),
        ]);
    }

    /**
     * Ubah tanggal header. Hanya selama header belum berisi baris sama sekali
     * (termasuk baris yang pernah dibatalkan), jadi tidak ada riwayat yang tanggalnya ikut berubah.
     */
    public function ubahTanggal(Transaction $in, string $date): Transaction
    {
        return DB::transaction(function () use ($in, $date) {
            $in = Transaction::lockForUpdate()->findOrFail($in->id);

            if ($in->type !== "in" || $in->voided_at) {
                $this->gagal("Header IN tidak valid.");
            }

            if ($in->items()->exists()) {
                $this->gagal(
                    "Tanggal hanya bisa diubah selama belum ada nomor seri di dalamnya (termasuk yang pernah dibatalkan). Hapus nomor seri yang salah dulu.",
                );
            }

            $baru = Carbon::parse($date);

            if ($in->trx_date->isSameDay($baru)) {
                $this->gagal("Tanggal sama dengan tanggal sekarang.");
            }

            $sudahAda = Transaction::where("type", "in")
                ->whereDate("trx_date", $baru->toDateString())
                ->whereNull("voided_at")
                ->where("id", "!=", $in->id)
                ->exists();

            if ($sudahAda) {
                $this->gagal(
                    "Tanggal " .
                        $baru->format("d-m-Y") .
                        " sudah punya data IN. Buka tanggal itu, atau pilih tanggal lain.",
                );
            }

            $lama = $in->trx_date->format("d-m-Y");
            $nama = auth()->user()->name ?? "-";
            $catatan = trim(
                ($in->notes ? $in->notes . "\n" : "") .
                    "Tanggal diubah dari {$lama} oleh {$nama} ({$baru->format(
                        "d-m-Y",
                    )})",
            );

            $in->update([
                "trx_date" => $baru->toDateString(),
                "updated_by" => auth()->id(),
                "notes" => $catatan,
            ]);

            Aktivitas::catat(
                "in.ubah_tanggal",
                "Ubah tanggal IN dari {$lama} ke " . $baru->format("d-m-Y"),
                "transaksi",
                $in->id,
                ["dari" => $lama, "ke" => $baru->format("d-m-Y")],
            );

            return $in;
        });
    }

    /** Hapus header tanggal yang masih kosong (tidak punya baris dan tidak punya riwayat). */
    public function hapusHeader(Transaction $in): void
    {
        DB::transaction(function () use ($in) {
            $in = Transaction::lockForUpdate()->findOrFail($in->id);

            if ($in->type !== "in") {
                $this->gagal("Header IN tidak valid.");
            }

            if (
                $in->items()->exists() ||
                SerialHistory::where("transaction_id", $in->id)->exists()
            ) {
                $this->gagal(
                    "Tanggal ini masih punya nomor seri (termasuk yang pernah dibatalkan), jadi tidak bisa dihapus.",
                );
            }

            Aktivitas::catat(
                "in.hapus_tanggal",
                "Hapus tanggal IN kosong " . $in->trx_date->format("d-m-Y"),
                "transaksi",
                $in->id,
                ["tanggal" => $in->trx_date->toDateString()],
            );

            $in->delete();
        });
    }

    /**
     * Tambah satu nomor seri ke header IN.
     * CS dan PID boleh kosong (disimpan "-", bisa diisi nanti dari halaman IN).
     * Kode produksi boleh kosong.
     *
     * @param array $data ['item_id','serial_no','kode_produksi','cs','pid','karung']
     */
    public function addSerial(Transaction $in, array $data): Transaction
    {
        $itemId = (int) ($data["item_id"] ?? 0);
        $serialNo = trim((string) ($data["serial_no"] ?? ""));

        $kode = trim((string) ($data["kode_produksi"] ?? ""));
        $kode = $kode === "" ? null : $kode;

        $cs = Lokasi::rapikan($data["cs"] ?? "");
        if ($cs === null || trim((string) $cs) === "") {
            $cs = "-";
        }

        $pid = Lokasi::rapikan($data["pid"] ?? "");
        if ($pid === null || trim((string) $pid) === "") {
            $pid = "-";
        }

        $karung = (int) ($data["karung"] ?? 0);

        if ($serialNo === "") {
            throw ValidationException::withMessages([
                "serial_no" => "Nomor seri wajib diisi.",
            ]);
        }

        return DB::transaction(function () use (
            $in,
            $itemId,
            $serialNo,
            $kode,
            $cs,
            $pid,
            $karung,
        ) {
            $in = Transaction::lockForUpdate()->findOrFail($in->id);

            if ($in->type !== "in" || $in->voided_at) {
                throw ValidationException::withMessages([
                    "serial_no" => "Header IN tidak valid.",
                ]);
            }

            $item = Item::find($itemId);

            if (!$item) {
                throw ValidationException::withMessages([
                    "item_id" => "Item tidak ditemukan.",
                ]);
            }

            $serial = Serial::where("serial_no", $serialNo)
                ->lockForUpdate()
                ->first();

            // 1 nomor seri = 1 item
            if ($serial && (int) $serial->item_id !== (int) $item->id) {
                throw ValidationException::withMessages([
                    "serial_no" => "No seri {$serialNo} sudah terdaftar pada item '{$serial->item->name}'.",
                ]);
            }

            // Nomor seri yang sedang OUT harus kembali lewat IN sisa dari OUT-nya, bukan IN baru.
            if ($serial && $serial->status === "out") {
                $out = TransactionItem::with("transaction")
                    ->where("serial_id", $serial->id)
                    ->whereNull("voided_at")
                    ->whereDoesntHave("returnItem")
                    ->whereHas("transaction", function ($q) {
                        $q->where("type", "out")
                            ->where("status", "posted")
                            ->whereNull("voided_at");
                    })
                    ->orderByDesc("id")
                    ->first();

                if ($out) {
                    $o = $out->transaction;
                    $do = $o->do_no ?: "-";
                    $tujuan = $o->tujuan?->name ?: "-";
                    $tgl = $o->trx_date->format("d-m-Y");

                    if ($out->settled_at) {
                        throw ValidationException::withMessages([
                            "serial_no" => "No seri {$serialNo} sudah OUT dan ditandai tuntas (DO {$do}, tujuan {$tujuan}, tanggal {$tgl}). Nomor seri tidak dipakai ulang. Kalau masih ada sisa, minta admin membatalkan tuntas lalu IN sisa.",
                        ]);
                    }

                    throw ValidationException::withMessages([
                        "serial_no" => "No seri {$serialNo} sedang OUT (DO {$do}, tujuan {$tujuan}, tanggal {$tgl}). Gunakan IN sisa dari OUT tersebut, bukan IN baru.",
                    ]);
                }
            }

            if (!$serial) {
                // Dibuat berstatus 'out' (kosong), lalu "masuk" lewat record() supaya riwayat konsisten.
                $serial = Serial::create([
                    "item_id" => $item->id,
                    "serial_no" => $serialNo,
                    "cs" => null,
                    "pid" => null,
                    "karung" => 0,
                    "kode_produksi" => $kode,
                    "status" => "out",
                    "created_by" => auth()->id(),
                ]);
            }

            // 1 nomor seri = 1 kode produksi: kalau masih kosong diisi, kalau sudah ada dan berbeda ditolak.
            if ($kode !== null && $serial->kode_produksi !== $kode) {
                if (
                    $serial->kode_produksi !== null &&
                    $serial->kode_produksi !== ""
                ) {
                    throw ValidationException::withMessages([
                        "kode_produksi" => "No seri {$serialNo} sudah terdaftar dengan kode produksi '{$serial->kode_produksi}'.",
                    ]);
                }

                $serial->update(["kode_produksi" => $kode]);
            }

            $in->items()->create([
                "serial_id" => $serial->id,
                "cs" => $cs,
                "pid" => $pid,
                "karung" => $karung,
            ]);

            // record() menolak kalau nomor seri masih berstatus 'in', CS/PID kosong, atau karung < 1
            $this->movement->record($serial, "in", $in->trx_date, $in, [
                "cs" => $cs,
                "pid" => $pid,
                "karung" => $karung,
            ]);

            return $in->load("items.serial.item");
        });
    }

    private function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(["trx_date" => $pesan]);
    }
}
