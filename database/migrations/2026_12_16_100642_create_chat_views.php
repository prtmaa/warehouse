<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW v_serial AS
            SELECT s.serial_no, i.name AS nama_barang, s.status, s.cs, s.pid, s.karung,
                   s.created_at AS dibuat_pada, s.updated_at AS diubah_pada
            FROM serials s JOIN items i ON i.id = s.item_id
        ");

        // Semua pergerakan barang yang sah (posted, tidak di-void)
        DB::statement("
            CREATE OR REPLACE VIEW v_item_transaksi AS
            SELECT t.id AS transaction_id, t.trx_date, t.type AS jenis,
                   t.tujuan, REGEXP_REPLACE(t.do_no, '~batal[0-9]+$', '') AS do_no,
                   s.serial_no, i.name AS nama_barang,
                   ti.cs, ti.pid, ti.karung,
                   ti.source_id, ti.settled_at
            FROM transaction_items ti
            JOIN transactions t ON t.id = ti.transaction_id
            JOIN serials s ON s.id = ti.serial_id
            JOIN items i ON i.id = s.item_id
            WHERE t.status = 'posted' AND t.voided_at IS NULL AND ti.voided_at IS NULL
        ");

        // Riwayat per serial, baris 'void' dibuang dan diganti flag dibatalkan
        DB::statement("
            CREATE OR REPLACE VIEW v_riwayat_serial AS
            SELECT s.serial_no, h.trx_date, h.created_at AS waktu, h.action AS aksi,
                   h.from_pid, h.to_pid, h.karung_before, h.karung_after, h.notes,
                   t.tujuan, REGEXP_REPLACE(t.do_no, '~batal[0-9]+$', '') AS do_no,
                   (v.id IS NOT NULL) AS dibatalkan, v.notes AS alasan_batal
            FROM serial_histories h
            JOIN serials s ON s.id = h.serial_id
            LEFT JOIN transactions t ON t.id = h.transaction_id
            LEFT JOIN serial_histories v ON v.reversal_of = h.id
            WHERE h.action <> 'void'
        ");
    }

    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS v_riwayat_serial");
        DB::statement("DROP VIEW IF EXISTS v_item_transaksi");
        DB::statement("DROP VIEW IF EXISTS v_serial");
    }
};
