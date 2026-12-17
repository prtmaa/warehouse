<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // v_riwayat_serial: tambah kolom from_cs dan to_cs
        DB::statement("
            CREATE OR REPLACE VIEW v_riwayat_serial AS
            SELECT s.serial_no, h.trx_date, h.created_at AS waktu, h.action AS aksi,
                   h.from_cs, h.from_pid, h.to_cs, h.to_pid,
                   h.karung_before, h.karung_after, h.notes,
                   t.tujuan, REGEXP_REPLACE(t.do_no, '~batal[0-9]+$', '') AS do_no,
                   (v.id IS NOT NULL) AS dibatalkan, v.notes AS alasan_batal
            FROM serial_histories h
            JOIN serials s ON s.id = h.serial_id
            LEFT JOIN transactions t ON t.id = h.transaction_id
            LEFT JOIN serial_histories v ON v.reversal_of = h.id
            WHERE h.action <> 'void'
        ");

        // v_item: ringkasan stok per barang (aman dijalankan ulang kalau sudah dibuat manual)
        DB::statement("
            CREATE OR REPLACE VIEW v_item AS
            SELECT i.name AS nama_barang,
                   COUNT(s.id) AS total_serial,
                   COALESCE(SUM(s.status = 'in'), 0) AS serial_di_gudang,
                   COALESCE(SUM(CASE WHEN s.status = 'in' THEN s.karung END), 0) AS stok_karung,
                   i.created_at AS dibuat_pada
            FROM items i
            LEFT JOIN serials s ON s.item_id = i.id
            GROUP BY i.id, i.name, i.created_at
        ");
    }

    public function down(): void
    {
        // kembalikan v_riwayat_serial ke versi tanpa kolom cs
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

        DB::statement("DROP VIEW IF EXISTS v_item");
    }
};
