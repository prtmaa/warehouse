<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SerialSeeder extends Seeder
{
    private const JUMLAH = 5000; // jumlah serial yang dibuat
    private const HARI = 60; // tersebar di 60 hari terakhir
    private const CHUNK = 500; // insert per 500 baris

    /** @var array<string,int> cache header IN per tanggal */
    private array $headers = [];

    public function run(): void
    {
        $userId = DB::table("users")->orderBy("id")->value("id");
        $itemIds = DB::table("items")->pluck("id")->all();

        if (!$userId) {
            $this->command?->error("Belum ada user. Buat user dulu.");
            return;
        }
        if (!$itemIds) {
            $this->command?->error("Belum ada item. Jalankan ItemSeeder dulu.");
            return;
        }

        // Nomor seri dummy berawalan DM + 6 digit. Dijalankan ulang akan melanjutkan nomor terakhir.
        $terakhir = DB::table("serials")
            ->whereRaw("serial_no REGEXP '^DM[0-9]{6}$'")
            ->max("serial_no");
        $mulai = $terakhir ? (int) substr($terakhir, 2) + 1 : 1;

        DB::transaction(function () use ($userId, $itemIds, $mulai) {
            for ($i = 0; $i < self::JUMLAH; $i += self::CHUNK) {
                $n = min(self::CHUNK, self::JUMLAH - $i);
                $batch = [];

                for ($j = 0; $j < $n; $j++) {
                    $tgl = Carbon::today()->subDays(mt_rand(0, self::HARI - 1));
                    $waktu = $tgl
                        ->copy()
                        ->setTime(
                            mt_rand(7, 17),
                            mt_rand(0, 59),
                            mt_rand(0, 59),
                        );
                    [$cs, $pid] = $this->lokasi();

                    $batch[] = [
                        "no" =>
                            "DM" .
                            str_pad(
                                (string) ($mulai + $i + $j),
                                6,
                                "0",
                                STR_PAD_LEFT,
                            ),
                        "item_id" => $itemIds[array_rand($itemIds)],
                        "cs" => $cs,
                        "pid" => $pid,
                        "karung" => [5, 10, 15, 15, 20][mt_rand(0, 4)],
                        "tgl" => $tgl->toDateString(),
                        "waktu" => $waktu,
                    ];
                }

                // 1) serials
                DB::table("serials")->insert(
                    array_map(
                        fn($b) => [
                            "item_id" => $b["item_id"],
                            "serial_no" => $b["no"],
                            "cs" => $b["cs"],
                            "pid" => $b["pid"],
                            "karung" => $b["karung"],
                            "status" => "in",
                            "created_by" => $userId,
                            "created_at" => $b["waktu"],
                            "updated_at" => $b["waktu"],
                        ],
                        $batch,
                    ),
                );

                $ids = DB::table("serials")
                    ->whereIn("serial_no", array_column($batch, "no"))
                    ->pluck("id", "serial_no");

                // 2) transaction_items dan 3) serial_histories
                $items = [];
                $hist = [];

                foreach ($batch as $b) {
                    $serialId = $ids[$b["no"]];
                    $trxId = $this->headerIn($b["tgl"], $userId);

                    $items[] = [
                        "transaction_id" => $trxId,
                        "serial_id" => $serialId,
                        "cs" => $b["cs"],
                        "pid" => $b["pid"],
                        "karung" => $b["karung"],
                        "created_at" => $b["waktu"],
                        "updated_at" => $b["waktu"],
                    ];

                    $hist[] = [
                        "serial_id" => $serialId,
                        "action" => "in",
                        "trx_date" => $b["tgl"],
                        "transaction_id" => $trxId,
                        "to_cs" => $b["cs"],
                        "to_pid" => $b["pid"],
                        "karung" => $b["karung"],
                        "karung_before" => 0,
                        "karung_after" => $b["karung"],
                        "created_by" => $userId,
                        "created_at" => $b["waktu"],
                    ];
                }

                DB::table("transaction_items")->insert($items);
                DB::table("serial_histories")->insert($hist);
            }
        });

        $this->command?->info(
            "Selesai: " .
                self::JUMLAH .
                " serial dummy dibuat (DM" .
                str_pad((string) $mulai, 6, "0", STR_PAD_LEFT) .
                " dan seterusnya).",
        );
    }

    /** Pakai header IN yang sudah ada untuk tanggal itu, atau buat baru (sama seperti InService::openDate). */
    private function headerIn(string $tgl, int $userId): int
    {
        return $this->headers[$tgl] ??=
            DB::table("transactions")
                ->where("type", "in")
                ->whereDate("trx_date", $tgl)
                ->whereNull("voided_at")
                ->value("id") ??
            DB::table("transactions")->insertGetId([
                "trx_date" => $tgl,
                "type" => "in",
                "status" => "posted",
                "posted_at" => now(),
                "posted_by" => $userId,
                "created_by" => $userId,
                "created_at" => now(),
                "updated_at" => now(),
            ]);
    }

    /** CS 1-3, PID format "AA 99-99" (dua huruf, spasi, dua angka, strip, dua angka). Sekitar 5% PID kosong, disimpan "-". */
    private function lokasi(): array
    {
        $cs = (string) mt_rand(1, 3);

        if (mt_rand(1, 100) <= 5) {
            return [$cs, "-"];
        }

        $huruf = chr(mt_rand(65, 90)) . chr(mt_rand(65, 90)); // A-Z
        $pid = sprintf("%s %02d-%02d", $huruf, mt_rand(1, 99), mt_rand(1, 99));

        return [$cs, $pid];
    }
}
