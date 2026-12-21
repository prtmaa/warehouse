<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder stok awal (transaksi IN) dari "Report Stock - Per Pallet - 2026-12-18".
 *
 * Data dibaca dari database/seeders/data/stock_in.csv
 * Jalankan: php artisan db:seed --class=StockInSeeder
 *
 * Membuat: 1 transaksi `in` (posted) + serials + transaction_items + serial_histories.
 * Aman dijalankan ulang: serial_no yang sudah ada dilewati.
 */
class StockInSeeder extends Seeder
{
    private const TRX_DATE = '2026-12-18';
    private const NOTES    = 'Import stok awal dari Report Stock Per Pallet 2026-12-18';
    private const CHUNK    = 500;

    public function run(): void
    {
        $path = database_path('seeders/data/stock_in.csv');
        if (!is_file($path)) {
            $this->command?->error("File tidak ditemukan: {$path}");
            return;
        }

        $userId = DB::table('users')->where('role', 'master')->value('id')
            ?? DB::table('users')->min('id');
        if (!$userId) {
            $this->command?->error('Tidak ada user. Buat user dulu sebelum seeding.');
            return;
        }

        // ---- baca CSV ----
        $rows = [];
        $fh = fopen($path, 'r');
        $header = fgetcsv($fh);
        while (($line = fgetcsv($fh)) !== false) {
            if (count($line) !== count($header)) {
                continue;
            }
            $rows[] = array_combine($header, $line);
        }
        fclose($fh);

        DB::transaction(function () use ($rows, $userId) {
            $now = now();

            // ---- item: pakai yang sudah ada, buat jika belum ada ----
            $itemIds = DB::table('items')->pluck('id', 'name')->all();
            foreach (array_unique(array_column($rows, 'item')) as $name) {
                if (!isset($itemIds[$name])) {
                    $itemIds[$name] = DB::table('items')->insertGetId([
                        'name' => $name, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $this->command?->warn("Item baru dibuat: {$name}");
                }
            }

            // ---- lewati serial yang sudah ada ----
            $existing = array_flip(DB::table('serials')->pluck('serial_no')->all());
            $rows = array_values(array_filter($rows, fn ($r) => !isset($existing[$r['serial_no']])));

            if (!$rows) {
                $this->command?->info('Tidak ada serial baru. Selesai.');
                return;
            }

            // ---- header transaksi IN ----
            $trxId = DB::table('transactions')->insertGetId([
                'trx_date'   => self::TRX_DATE,
                'type'       => 'in',
                'status'     => 'posted',
                'posted_at'  => $now,
                'posted_by'  => $userId,
                'notes'      => self::NOTES,
                'created_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach (array_chunk($rows, self::CHUNK) as $chunk) {
                $serials = [];
                foreach ($chunk as $r) {
                    $serials[] = [
                        'item_id'    => $itemIds[$r['item']],
                        'serial_no'  => $r['serial_no'],
                        'cs'         => $r['cs'],
                        'pid'        => $r['pid'],
                        'karung'     => $this->karung($r['bag']),
                        'status'     => 'in',
                        'created_by' => $userId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                DB::table('serials')->insert($serials);

                $ids = DB::table('serials')
                    ->whereIn('serial_no', array_column($chunk, 'serial_no'))
                    ->pluck('id', 'serial_no');

                $items = [];
                $histories = [];
                foreach ($chunk as $r) {
                    $karung   = $this->karung($r['bag']);
                    $serialId = $ids[$r['serial_no']];

                    $items[] = [
                        'transaction_id' => $trxId,
                        'serial_id'      => $serialId,
                        'cs'             => $r['cs'],
                        'pid'            => $r['pid'],
                        'karung'         => $karung,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ];
                    $histories[] = [
                        'serial_id'      => $serialId,
                        'action'         => 'in',
                        'trx_date'       => self::TRX_DATE,
                        'transaction_id' => $trxId,
                        'to_cs'          => $r['cs'],
                        'to_pid'         => $r['pid'],
                        'karung'         => $karung,
                        'karung_before'  => 0,
                        'karung_after'   => $karung,
                        'notes'          => $r['keterangan'] !== '' ? $r['keterangan'] : null,
                        'created_by'     => $userId,
                        'created_at'     => $now,
                    ];
                }
                DB::table('transaction_items')->insert($items);
                DB::table('serial_histories')->insert($histories);
            }

            $this->command?->info(count($rows) . ' serial berhasil di-IN-kan (transaksi #' . $trxId . ').');
        });
    }

    /**
     * Kolom Bag/Ctn di Excel kadang pecahan (0.95, 0.33, ...) karena karung tidak penuh,
     * sedangkan kolom `karung` bertipe integer. Dibulatkan KE ATAS (0.17 => 1, 0 => 0).
     * Ganti ke round()/floor() di sini kalau aturan bisnisnya berbeda.
     */
    private function karung(string $bag): int
    {
        return (int) ceil((float) $bag - 1e-9);
    }
}
