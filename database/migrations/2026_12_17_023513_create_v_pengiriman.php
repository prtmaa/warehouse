<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW v_pengiriman AS
            SELECT t.trx_date, tj.name AS tujuan,
                   REGEXP_REPLACE(t.do_no, '~batal[0-9]+$', '') AS do_no,
                   s.serial_no, i.name AS nama_barang,
                   o.karung AS keluar,
                   COALESCE(r.karung, 0) AS kembali,
                   o.karung - COALESCE(r.karung, 0) AS selisih,
                   (o.settled_at IS NOT NULL) AS settled,
                   o.settled_at
            FROM transaction_items o
            JOIN transactions t ON t.id = o.transaction_id
                 AND t.type = 'out' AND t.status = 'posted' AND t.voided_at IS NULL
            LEFT JOIN tujuan tj ON tj.id = t.tujuan_id
            JOIN serials s ON s.id = o.serial_id
            JOIN items i ON i.id = s.item_id
            LEFT JOIN transaction_items r ON r.source_id = o.id AND r.voided_at IS NULL
            WHERE o.voided_at IS NULL
        ");
    }

    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS v_pengiriman");
    }
};
