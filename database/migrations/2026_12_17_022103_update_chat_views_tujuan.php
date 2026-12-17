<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW v_item_transaksi AS
            SELECT t.id AS transaction_id, t.trx_date, t.type AS jenis,
                   tj.name AS tujuan,
                   REGEXP_REPLACE(t.do_no, '~batal[0-9]+$', '') AS do_no,
                   s.serial_no, i.name AS nama_barang,
                   ti.cs, ti.pid, ti.karung, ti.source_id, ti.settled_at
            FROM transaction_items ti
            JOIN transactions t ON t.id = ti.transaction_id
            LEFT JOIN tujuan tj ON tj.id = t.tujuan_id
            JOIN serials s ON s.id = ti.serial_id
            JOIN items i ON i.id = s.item_id
            WHERE t.status = 'posted' AND t.voided_at IS NULL AND ti.voided_at IS NULL
        ");

        DB::statement("
            CREATE OR REPLACE VIEW v_riwayat_serial AS
            SELECT s.serial_no, h.trx_date, h.created_at AS waktu, h.action AS aksi,
                   h.from_cs, h.from_pid, h.to_cs, h.to_pid,
                   h.karung_before, h.karung_after, h.notes,
                   tj.name AS tujuan,
                   REGEXP_REPLACE(t.do_no, '~batal[0-9]+$', '') AS do_no,
                   (v.id IS NOT NULL) AS dibatalkan, v.notes AS alasan_batal
            FROM serial_histories h
            JOIN serials s ON s.id = h.serial_id
            LEFT JOIN transactions t ON t.id = h.transaction_id
            LEFT JOIN tujuan tj ON tj.id = t.tujuan_id
            LEFT JOIN serial_histories v ON v.reversal_of = h.id
            WHERE h.action <> 'void'
        ");

        // Daftar tujuan beserta jumlah pengiriman (DO) yang sah
        DB::statement("
            CREATE OR REPLACE VIEW v_tujuan AS
            SELECT tj.name AS nama_tujuan, COUNT(t.id) AS jumlah_do
            FROM tujuan tj
            LEFT JOIN transactions t ON t.tujuan_id = tj.id
                 AND t.type = 'out' AND t.status = 'posted' AND t.voided_at IS NULL
            GROUP BY tj.id, tj.name
        ");
    }

    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS v_tujuan");
        // v_item_transaksi dan v_riwayat_serial tidak dikembalikan ke versi lama,
        // karena kolom transactions.tujuan sudah tidak ada.
    }
};
