<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SerialTracker
{
    public function __construct(private GroqClient $ai) {}

    /** Cari nomor seri yang valid (hanya jika ada kata kunci tracking atau pesan berisi nomor saja). */
    public function findSerial(string $message): ?object
    {
        $hasKeyword = preg_match(
            "/\b(serial|seri|tracking|track|lacak|riwayat|history|posisi|dimana|di mana)\b/i",
            $message,
        );
        $onlyNumber = preg_match('/^\s*[A-Za-z0-9\-]{3,}\s*\??\s*$/', $message);

        if (!$hasKeyword && !$onlyNumber) {
            return null;
        }

        preg_match_all("/[A-Za-z0-9\-]{3,}/", $message, $m);
        if (empty($m[0])) {
            return null;
        }

        return DB::table("serials")
            ->join("items", "items.id", "=", "serials.item_id")
            ->select(
                "serials.id",
                "serials.serial_no",
                "items.name as nama_barang",
                "serials.status",
                "serials.cs",
                "serials.pid",
                "serials.karung",
            )
            ->whereIn("serials.serial_no", array_unique($m[0]))
            ->first();
    }

    /** Data lengkap satu nomor seri untuk dipakai agen AI. */
    public function trackData(string $serialNo): ?array
    {
        $serial = DB::table("serials")
            ->join("items", "items.id", "=", "serials.item_id")
            ->select(
                "serials.id",
                "serials.serial_no",
                "items.name as nama_barang",
                "serials.status",
                "serials.cs",
                "serials.pid",
                "serials.karung",
            )
            ->where("serials.serial_no", trim($serialNo))
            ->first();

        return $serial ? $this->collect($serial) : null;
    }

    public function reply(string $message): string
    {
        $serial = $this->findSerial($message);

        if (!$serial) {
            return 'Saya tidak menemukan nomor seri di pesan Anda. Coba tulis, misalnya: "tracking serial 0012".';
        }

        $data = $this->collect($serial);

        try {
            return $this->narrate($message, $data);
        } catch (\Throwable $e) {
            report($e);
            return $this->fallback($data); // AI gagal / kuota habis
        }
    }

    private function collect(object $serial): array
    {
        $timeline = DB::select(
            "
        SELECT h.created_at, h.action,
               h.from_cs, h.from_pid, h.to_cs, h.to_pid,
               h.karung_before, h.karung_after, tj.name AS tujuan,
               REGEXP_REPLACE(t.do_no, '~batal[0-9]+$', '') AS do_no,
               (v.id IS NOT NULL) AS dibatalkan,
               v.notes AS alasan_batal
        FROM serial_histories h
        LEFT JOIN transactions t ON t.id = h.transaction_id
        LEFT JOIN tujuan tj ON tj.id = t.tujuan_id
        LEFT JOIN serial_histories v ON v.reversal_of = h.id
        WHERE h.serial_id = ? AND h.action <> 'void'
        ORDER BY h.id
    ",
            [$serial->id],
        );

        $lastOut = null;
        if ($serial->status === "out") {
            $lastOut = DB::selectOne(
                "
            SELECT h.from_cs, h.from_pid, h.created_at, tj.name AS tujuan,
                   REGEXP_REPLACE(t.do_no, '~batal[0-9]+$', '') AS do_no
            FROM serial_histories h
            JOIN transactions t ON t.id = h.transaction_id
            LEFT JOIN tujuan tj ON tj.id = t.tujuan_id
            WHERE h.serial_id = ? AND h.action = 'out'
              AND NOT EXISTS (SELECT 1 FROM serial_histories v WHERE v.reversal_of = h.id)
            ORDER BY h.id DESC LIMIT 1
        ",
                [$serial->id],
            );
        }

        $returns = DB::select(
            "
        SELECT tj.name AS tujuan,
               REGEXP_REPLACE(t.do_no, '~batal[0-9]+$', '') AS do_no,
               o.karung AS keluar, COALESCE(r.karung, 0) AS kembali,
               o.karung - COALESCE(r.karung, 0) AS selisih,
               (o.settled_at IS NOT NULL) AS settled
        FROM transaction_items o
        JOIN transactions t ON t.id = o.transaction_id AND t.type = 'out'
        LEFT JOIN tujuan tj ON tj.id = t.tujuan_id
        LEFT JOIN transaction_items r ON r.source_id = o.id AND r.voided_at IS NULL
        WHERE o.serial_id = ? AND t.voided_at IS NULL AND o.voided_at IS NULL
    ",
            [$serial->id],
        );

        return [
            "serial" => $serial,
            "timeline" => $timeline,
            "posisi_terakhir_keluar" => $lastOut,
            "pengiriman_dan_return" => $returns,
        ];
    }

    private function narrate(string $question, array $data): string
    {
        $prompt =
            "Kamu asisten gudang. Jawab dalam bahasa Indonesia, singkat dan jelas, " .
            "hanya berdasarkan data JSON di bawah.\n" .
            "Aturan:\n" .
            "- Kejadian dengan dibatalkan=1 dianggap tidak terjadi; sebutkan sebagai dibatalkan beserta alasannya.\n" .
            "- serial.status 'in' = ada di gudang pada pid tersebut; 'out' = sudah keluar.\n" .
            "- Jangan menebak penyebab selisih karung.\n" .
            "- Jangan mengarang data yang tidak ada.\n" .
            "- serial.nama_barang adalah nama item/barang dari serial tersebut.\n" .
            "- Jangan gunakan format markdown, tulis teks biasa.\n\n" .
            "- cs dan pid adalah dua kode lokasi/posisi serial; selalu sebutkan keduanya bersama (contoh: CS 1, PID AB2).\n" .
            "- from_cs/from_pid adalah posisi asal, to_cs/to_pid adalah posisi tujuan pada tiap kejadian; nilai kosong (null) berarti tidak ada.\n" .
            "Pertanyaan: {$question}\n\nData: " .
            json_encode($data, JSON_UNESCAPED_UNICODE);

        return $this->ai->generate($prompt);
    }

    /** Jawaban tanpa AI, supaya chatbox tetap berfungsi. */
    private function fallback(array $d): string
    {
        $s = $d["serial"];
        $lines = [
            "Serial {$s->serial_no} ({$s->nama_barang}): status {$s->status}" .
            ($s->status === "in"
                ? ", CS {$s->cs}, PID {$s->pid}, {$s->karung} karung."
                : "."),
            "",
            "Riwayat:",
        ];

        foreach ($d["timeline"] as $e) {
            $dari =
                $e->from_pid !== null
                    ? "CS {$e->from_cs}/PID {$e->from_pid}"
                    : "-";
            $ke = $e->to_pid !== null ? "CS {$e->to_cs}/PID {$e->to_pid}" : "-";
            $lines[] =
                "- {$e->created_at} | {$e->action} | {$dari} -> {$ke}" .
                ($e->tujuan ? " | tujuan {$e->tujuan}" : "") .
                " | {$e->karung_before} -> {$e->karung_after} karung" .
                ($e->dibatalkan ? " (DIBATALKAN: {$e->alasan_batal})" : "");
        }

        return implode("\n", $lines);
    }
}
