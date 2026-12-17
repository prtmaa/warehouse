<?php

namespace App\Services\Warehouse;

use App\Models\Serial;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * MOVE: pindahkan satu atau banyak nomor seri ke CS dan PID yang sama.
 * Dipakai untuk memperbaiki CS/PID setelah IN dan untuk penggabungan.
 * Nomor serinya tetap terpisah, hanya lokasinya yang disamakan. Karung tidak berubah.
 */
class MoveService
{
    public function __construct(private SerialMovementService $movement) {}

    /**
     * @param int[] $serialIds
     * @return array{transaksi: Transaction, dipindah: int, dilewati: string[]}
     *         dilewati = nomor seri yang sudah berada di CS/PID tujuan
     */
    public function pindahkan(array $serialIds, string $cs, string $pid, string $date, ?string $notes = null): array
    {
        $cs  = Lokasi::rapikan($cs);
        $pid = Lokasi::rapikan($pid);

        if ($cs === '' || $pid === '') {
            $this->gagal('cs', 'CS dan PID tujuan wajib diisi.');
        }

        $ids = collect($serialIds)->map(fn ($i) => (int) $i)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            $this->gagal('serial_ids', 'Pilih minimal satu nomor seri.');
        }

        return DB::transaction(function () use ($ids, $cs, $pid, $date, $notes) {
            // urut id supaya dua pemindahan bersamaan tidak saling mengunci
            $serials = Serial::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();

            if ($serials->count() !== $ids->count()) {
                $this->gagal('serial_ids', 'Ada nomor seri yang tidak ditemukan.');
            }

            $sedangOut = $serials->where('status', '!=', 'in');

            if ($sedangOut->isNotEmpty()) {
                $this->gagal(
                    'serial_ids',
                    'Nomor seri berikut tidak ada di gudang (sedang OUT): ' . $sedangOut->pluck('serial_no')->implode(', ') . '.'
                );
            }

            $dilewati = [];

            $dipindah = $serials->filter(function ($s) use ($cs, $pid, &$dilewati) {
                if ($s->cs === $cs && $s->pid === $pid) {
                    $dilewati[] = $s->serial_no;

                    return false;
                }

                return true;
            });

            if ($dipindah->isEmpty()) {
                $this->gagal('cs', "Semua nomor seri yang dipilih sudah berada di CS {$cs} / PID {$pid}.");
            }

            $trx = Transaction::create([
                'trx_date'   => $date,
                'type'       => 'move',
                'status'     => 'posted',
                'posted_at'  => now(),
                'posted_by'  => auth()->id(),
                'notes'      => $notes,
                'created_by' => auth()->id(),
            ]);

            foreach ($dipindah as $serial) {
                $trx->items()->create([
                    'serial_id' => $serial->id,
                    'cs'        => $cs,
                    'pid'       => $pid,
                    'karung'    => $serial->karung,
                ]);

                $this->movement->record($serial, 'move', $trx->trx_date, $trx, [
                    'cs' => $cs, 'pid' => $pid,
                ]);
            }

            return [
                'transaksi' => $trx,
                'dipindah'  => $dipindah->count(),
                'dilewati'  => $dilewati,
            ];
        });
    }

    private function gagal(string $kunci, string $pesan): never
    {
        throw ValidationException::withMessages([$kunci => $pesan]);
    }
}
