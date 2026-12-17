<?php

namespace App\Services\Warehouse;

use App\Models\Serial;
use App\Models\SerialHistory;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya tempat yang boleh mengubah cs/pid/karung/status pada serials.
 * Setiap perubahan otomatis menulis satu baris serial_histories.
 * Panggil SELALU di dalam DB::transaction.
 */
class SerialMovementService
{
    /**
     * @param string $action in | out | return | move
     * @param array  $to     ['cs' => ..., 'pid' => ..., 'karung' => ...] (tidak dipakai untuk 'out')
     */
    public function record(
        Serial $serial,
        string $action,
        $date,
        ?Transaction $trx = null,
        array $to = [],
        ?string $notes = null
    ): SerialHistory {
        $this->guardStatus($serial, $action);

        $before  = (int) $serial->karung;
        $fromCs  = $serial->cs;
        $fromPid = $serial->pid;

        if (in_array($action, ['in', 'return', 'move'], true)) {
            $to['cs']  = Lokasi::rapikan($to['cs'] ?? '');
            $to['pid'] = Lokasi::rapikan($to['pid'] ?? '');

            if ($to['cs'] === '' || $to['pid'] === '') {
                $this->fail("CS dan PID wajib diisi untuk {$serial->serial_no}.");
            }
        }

        if (in_array($action, ['in', 'return'], true) && (int) ($to['karung'] ?? 0) < 1) {
            $this->fail("Jumlah karung untuk {$serial->serial_no} minimal 1.");
        }

        if ($action === 'move' && $to['cs'] === $fromCs && $to['pid'] === $fromPid) {
            $this->fail("Lokasi baru {$serial->serial_no} sama dengan lokasi sekarang.");
        }

        // [cs baru, pid baru, karung sesudah, karung pada kejadian, status baru]
        [$toCs, $toPid, $after, $eventKarung, $status] = match ($action) {
            'in', 'return' => [$to['cs'], $to['pid'], (int) $to['karung'], (int) $to['karung'], 'in'],
            'out'          => [null, null, 0, $before, 'out'],
            'move'         => [$to['cs'], $to['pid'], $before, $before, 'in'],
        };

        $history = SerialHistory::create([
            'serial_id'      => $serial->id,
            'action'         => $action,
            'trx_date'       => $date,
            'transaction_id' => $trx?->id,
            'from_cs'        => $fromCs,
            'from_pid'       => $fromPid,
            'to_cs'          => $toCs,
            'to_pid'         => $toPid,
            'karung'         => $eventKarung,
            'karung_before'  => $before,
            'karung_after'   => $after,
            'notes'          => $notes,
            'created_by'     => auth()->id(),
        ]);

        $serial->update([
            'cs'     => $toCs,
            'pid'    => $toPid,
            'karung' => $after,
            'status' => $status,
        ]);

        return $history;
    }

    /**
     * KOREKSI (mis. hasil stok opname): ubah karung / CS / PID nomor seri yang sedang di gudang.
     * Alasan wajib. Tercatat sebagai riwayat 'adjust' (tanpa dokumen transaksi).
     *
     * @param array $to ['cs'?, 'pid'?, 'karung'?] yang kosong/tidak dikirim = tetap
     */
    public function adjust(Serial $serial, $date, array $to, string $reason): SerialHistory
    {
        $reason = trim($reason);

        if ($reason === '') {
            $this->fail('Alasan koreksi wajib diisi.');
        }

        if ($serial->status !== 'in') {
            $this->fail("Nomor seri {$serial->serial_no} sedang OUT, tidak bisa dikoreksi.");
        }

        $pilih = function (string $kunci, $bawaan) use ($to) {
            $nilai = $to[$kunci] ?? null;

            return ($nilai === null || trim((string) $nilai) === '') ? $bawaan : trim((string) $nilai);
        };

        $cs     = Lokasi::rapikan($pilih('cs', $serial->cs));
        $pid    = Lokasi::rapikan($pilih('pid', $serial->pid));
        $karung = (int) $pilih('karung', $serial->karung);

        if ($karung < 1) {
            $this->fail('Karung minimal 1. Kalau sudah habis, lakukan OUT.');
        }

        $before = (int) $serial->karung;

        if ($cs === $serial->cs && $pid === $serial->pid && $karung === $before) {
            $this->fail('Tidak ada yang berubah.');
        }

        $history = SerialHistory::create([
            'serial_id'      => $serial->id,
            'action'         => 'adjust',
            'trx_date'       => $date,
            'transaction_id' => null,
            'from_cs'        => $serial->cs,
            'from_pid'       => $serial->pid,
            'to_cs'          => $cs,
            'to_pid'         => $pid,
            'karung'         => $karung,
            'karung_before'  => $before,
            'karung_after'   => $karung,
            'notes'          => $reason,
            'created_by'     => auth()->id(),
        ]);

        $serial->update(['cs' => $cs, 'pid' => $pid, 'karung' => $karung]);

        return $history;
    }

    /**
     * VOID: batalkan satu kejadian (in/out/return/move/adjust) dengan mengembalikan nomor seri
     * ke kondisi sebelum kejadian itu. Ditulis sebagai riwayat baru 'void', riwayat lama tidak diubah.
     *
     * Aturan: hanya kejadian TERAKHIR yang masih berlaku untuk nomor seri itu yang boleh dibatalkan
     * (kalau tidak, kejadian setelahnya jadi tidak masuk akal).
     */
    public function reverse(SerialHistory $original, string $reason, $date = null): SerialHistory
    {
        $reason = trim($reason);

        if ($reason === '') {
            $this->fail('Alasan pembatalan wajib diisi.');
        }

        if (! in_array($original->action, ['in', 'out', 'return', 'move', 'adjust'], true)) {
            $this->fail('Kejadian ini tidak bisa dibatalkan.');
        }

        if (SerialHistory::where('reversal_of', $original->id)->exists()) {
            $this->fail('Kejadian ini sudah dibatalkan.');
        }

        $serial = Serial::lockForUpdate()->findOrFail($original->serial_id);

        // 1) Tidak boleh ada kejadian lain (yang masih berlaku) setelahnya
        $setelahnya = SerialHistory::where('serial_id', $serial->id)
            ->where('id', '>', $original->id)
            ->where('action', '!=', 'void')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('serial_histories as v')
                    ->whereColumn('v.reversal_of', 'serial_histories.id');
            })
            ->orderBy('id')
            ->first();

        if ($setelahnya) {
            $aksi = strtoupper($setelahnya->action);
            $tgl  = $setelahnya->trx_date->format('d-m-Y');

            $this->fail("{$serial->serial_no}: tidak bisa dibatalkan karena ada kejadian {$aksi} tanggal {$tgl} sesudahnya. Batalkan kejadian itu dulu.");
        }

        // 2) Kondisi sekarang harus sama dengan kondisi tepat setelah kejadian itu
        $statusSetelah = $original->to_cs === null ? 'out' : 'in';

        if (
            $serial->status !== $statusSetelah
            || $serial->cs !== $original->to_cs
            || $serial->pid !== $original->to_pid
            || (int) $serial->karung !== (int) $original->karung_after
        ) {
            $this->fail("{$serial->serial_no}: kondisi sekarang tidak sesuai dengan riwayatnya (kemungkinan data pernah diubah manual). Periksa dulu sebelum membatalkan.");
        }

        // 3) Kembalikan ke kondisi sebelum kejadian
        $statusSebelum = $original->from_cs === null ? 'out' : 'in';
        $kembaliKarung = (int) $original->karung_before;

        $history = SerialHistory::create([
            'serial_id'      => $serial->id,
            'action'         => 'void',
            'trx_date'       => $date ?? now()->toDateString(),
            'transaction_id' => $original->transaction_id,
            'reversal_of'    => $original->id,
            'from_cs'        => $serial->cs,
            'from_pid'       => $serial->pid,
            'to_cs'          => $original->from_cs,
            'to_pid'         => $original->from_pid,
            'karung'         => (int) $serial->karung,
            'karung_before'  => (int) $serial->karung,
            'karung_after'   => $kembaliKarung,
            'notes'          => $reason,
            'created_by'     => auth()->id(),
        ]);

        $serial->update([
            'cs'     => $original->from_cs,
            'pid'    => $original->from_pid,
            'karung' => $kembaliKarung,
            'status' => $statusSebelum,
        ]);

        return $history;
    }

    private function guardStatus(Serial $serial, string $action): void
    {
        // out & move: barang harus sedang di gudang. in & return: barang harus sedang di luar.
        $needsIn = in_array($action, ['out', 'move'], true);
        $ok = $needsIn ? $serial->status === 'in' : $serial->status === 'out';

        if (! $ok) {
            $label = strtoupper($action);

            if (! $needsIn) {
                // in / return, tapi barang masih tercatat di gudang
                $this->fail("Nomor seri {$serial->serial_no} sudah ada di gudang (status IN).");
            }

            $this->fail("Nomor seri {$serial->serial_no} sedang OUT, tidak bisa {$label}.");
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['rows' => $message]);
    }
}
