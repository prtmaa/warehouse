<?php

namespace App\Services\Warehouse;

use App\Models\Serial;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur OUT: createDraft -> addSerials (boleh berkali-kali) -> post.
 * Selama draft, stok dan riwayat belum berubah. OUT selalu mengeluarkan seluruh karung nomor seri.
 */
class OutService
{
    public function __construct(private SerialMovementService $movement) {}

    /**
     * Buat draft OUT. Nomor DO dibuat otomatis (lihat NomorDo).
     *
     * @param array $data ['trx_date','tujuan_id','notes']
     */
    public function createDraft(array $data): Transaction
    {
        $tanggal = Carbon::parse($data["trx_date"]);

        for ($coba = 1; ; $coba++) {
            try {
                return Transaction::create([
                    "trx_date" => $data["trx_date"],
                    "type" => "out",
                    "status" => "draft",
                    "tujuan_id" => $data["tujuan_id"],
                    "do_no" => NomorDo::berikutnya($tanggal),
                    "notes" => $data["notes"] ?? null,
                    "created_by" => auth()->id(),
                ]);
            } catch (QueryException $e) {
                // 23000 = nomor DO bentrok (kolom unik). Buat nomor lagi, maksimal 3 kali.
                if ($coba >= 3 || (string) $e->getCode() !== "23000") {
                    throw $e;
                }
            }
        }
    }

    /** Ubah tanggal, tujuan, atau catatan selama masih draft. Nomor DO tidak berubah. */
    public function updateDraft(Transaction $out, array $data): Transaction
    {
        return DB::transaction(function () use ($out, $data) {
            $out = Transaction::lockForUpdate()->findOrFail($out->id);
            $this->assertDraft($out);

            $out->update([
                "trx_date" => $data["trx_date"],
                "tujuan_id" => $data["tujuan_id"],
                "notes" => $data["notes"] ?? null,
                "updated_by" => auth()->id(),
            ]);

            return $out;
        });
    }

    /** @param string[] $serialNos */
    public function addSerials(Transaction $out, array $serialNos): Transaction
    {
        return DB::transaction(function () use ($out, $serialNos) {
            $out = Transaction::lockForUpdate()->findOrFail($out->id);
            $this->assertDraft($out);

            // huruf besar/kecil dianggap sama (collation database juga begitu)
            $nos = collect($serialNos)
                ->map(fn($s) => trim((string) $s))
                ->filter()
                ->unique(fn($s) => mb_strtolower($s))
                ->values();

            if ($nos->isEmpty()) {
                $this->fail("Nomor seri kosong.");
            }

            $serials = Serial::whereIn("serial_no", $nos)
                ->lockForUpdate()
                ->get()
                ->keyBy(fn($s) => mb_strtolower($s->serial_no));

            foreach ($nos as $no) {
                $serial = $serials[mb_strtolower($no)] ?? null;

                if (!$serial) {
                    $this->fail("Nomor seri {$no} tidak ditemukan.");
                }

                if ($serial->status !== "in") {
                    $this->fail(
                        "Nomor seri {$serial->serial_no} tidak ada di gudang (status {$serial->status}).",
                    );
                }

                $draftLain = TransactionItem::where("serial_id", $serial->id)
                    ->whereHas(
                        "transaction",
                        fn($q) => $q
                            ->where("type", "out")
                            ->where("status", "draft")
                            ->whereNull("voided_at"),
                    )
                    ->with("transaction:id,do_no")
                    ->first();

                if ($draftLain) {
                    $do = $draftLain->transaction->do_no;
                    $ini = (int) $draftLain->transaction_id === (int) $out->id;

                    $this->fail(
                        $ini
                            ? "Nomor seri {$serial->serial_no} sudah ada di OUT ini."
                            : "Nomor seri {$serial->serial_no} sudah ada di draft OUT lain (DO {$do}).",
                    );
                }

                $out->items()->create([
                    "serial_id" => $serial->id,
                    "cs" => $serial->cs,
                    "pid" => $serial->pid,
                    "karung" => $serial->karung,
                ]);
            }

            return $out->load("items.serial.item");
        });
    }

    public function removeSerial(Transaction $out, int $transactionItemId): void
    {
        DB::transaction(function () use ($out, $transactionItemId) {
            $out = Transaction::lockForUpdate()->findOrFail($out->id);
            $this->assertDraft($out);

            $dihapus = $out->items()->whereKey($transactionItemId)->delete();

            if (!$dihapus) {
                $this->fail("Nomor seri tidak ditemukan di OUT ini.");
            }
        });
    }

    public function deleteDraft(Transaction $out): void
    {
        DB::transaction(function () use ($out) {
            $out = Transaction::lockForUpdate()->findOrFail($out->id);
            $this->assertDraft($out);

            $out->items()->delete();
            $out->delete();
        });
    }

    /** Konfirmasi: barang benar-benar keluar. Semua nomor seri berhasil atau tidak sama sekali. */
    public function post(Transaction $out): Transaction
    {
        return DB::transaction(function () use ($out) {
            $out = Transaction::lockForUpdate()->findOrFail($out->id);
            $this->assertDraft($out);

            $rows = $out->items()->orderBy("id")->lockForUpdate()->get();

            if ($rows->isEmpty()) {
                $this->fail("OUT belum berisi nomor seri.");
            }

            foreach ($rows as $row) {
                $serial = Serial::lockForUpdate()->findOrFail($row->serial_id);

                if ($serial->status !== "in") {
                    $this->fail(
                        "Nomor seri {$serial->serial_no} sudah tidak ada di gudang. Hapus dari daftar lalu posting lagi.",
                    );
                }

                // Snapshot terbaru (bisa berubah karena MOVE sejak ditambahkan) sebelum cs/pid dikosongkan
                $row->update([
                    "cs" => $serial->cs,
                    "pid" => $serial->pid,
                    "karung" => $serial->karung,
                ]);

                $this->movement->record($serial, "out", $out->trx_date, $out);
            }

            $out->update([
                "status" => "posted",
                "posted_at" => now(),
                "posted_by" => auth()->id(),
            ]);

            return $out->load("items.serial.item");
        });
    }

    private function assertDraft(Transaction $out): void
    {
        if (
            $out->type !== "out" ||
            $out->status !== "draft" ||
            $out->voided_at
        ) {
            $this->fail(
                "Hanya draft OUT yang bisa diubah. OUT yang sudah diposting hanya bisa dibatalkan oleh admin atau master.",
            );
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(["rows" => $message]);
    }
}
