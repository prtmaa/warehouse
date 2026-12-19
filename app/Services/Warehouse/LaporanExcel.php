<?php

namespace App\Services\Warehouse;

use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pembuat file Excel:
 *  - inHarian(): IN satu tanggal. Satu sheet per user yang menginput hari itu (+ sheet "IN Sisa" kalau ada).
 *  - outPerDo(): satu DO.
 *
 * Semua teks ditulis sebagai teks (bukan rumus), jadi isi seperti "=1+1" atau "-5" dari data tidak dieksekusi Excel.
 * Butuh: composer require phpoffice/phpspreadsheet
 */
class LaporanExcel
{
    // ---------------------------------------------------------------
    // IN per hari
    // ---------------------------------------------------------------

    public function inHarian(Transaction $in): Spreadsheet
    {
        $book = new Spreadsheet();
        $dipakai = [];
        $pertama = true;
        $tanggal = $in->trx_date->format('d-m-Y');

        $rows = TransactionItem::query()
            ->join('serials as s', 's.id', '=', 'transaction_items.serial_id')
            ->join('items as i', 'i.id', '=', 's.item_id')
            ->leftJoin('serial_histories as h', function ($j) {
                $j->on('h.transaction_id', '=', 'transaction_items.transaction_id')
                    ->on('h.serial_id', '=', 'transaction_items.serial_id')
                    ->where('h.action', '=', 'in');
            })
            ->leftJoin('users as u', 'u.id', '=', 'h.created_by')
            ->where('transaction_items.transaction_id', $in->id)
            ->whereNull('transaction_items.voided_at')
            ->select(
                'transaction_items.id',
                'transaction_items.cs',
                'transaction_items.pid',
                'transaction_items.karung',
                's.serial_no',
                'i.name as item_name',
                'h.created_at as waktu_input',
                'h.created_by as pelaku_id',
                'u.name as pelaku',
            )
            ->orderBy('transaction_items.id')
            ->get();

        // satu kelompok per user; yang menginput paling awal ditaruh di sheet pertama
        $kelompok = $rows
            ->groupBy(fn($r) => $r->pelaku_id ?? 0)
            ->sortBy(fn($g) => (string) $g->min('waktu_input'));

        foreach ($kelompok as $baris) {
            $nama = $baris->first()->pelaku ?: 'Tanpa user';

            $sheet = $pertama ? $book->getActiveSheet() : $book->createSheet();
            $pertama = false;
            $sheet->setTitle($this->namaSheet($nama, $dipakai));

            $this->tulis($sheet, 'A1', "IN Tanggal {$tanggal}", true, 14);
            $this->tulis($sheet, 'A2', "Diinput oleh: {$nama}");
            $this->tulis($sheet, 'A3', 'Diunduh: ' . now()->format('d-m-Y H:i'));

            $this->tabel(
                $sheet,
                5,
                ['No', 'Item', 'No Seri', 'CS', 'PID', 'Karung', 'Waktu Input'],
                $baris->map(fn($r) => [
                    $r->item_name,
                    $r->serial_no,
                    $r->cs,
                    $r->pid,
                    (int) $r->karung,
                    $r->waktu_input ? Carbon::parse($r->waktu_input)->format('d-m-Y H:i') : '',
                ])->all(),
                [4 => 'angka'], // Karung (indeks kolom pada baris data, tanpa kolom No)
                ['Total', $baris->count() . ' nomor seri', '', '', (int) $baris->sum('karung'), ''],
            );
        }

        if ($pertama) {
            // belum ada nomor seri pada tanggal ini
            $sheet = $book->getActiveSheet();
            $sheet->setTitle('IN');
            $this->tulis($sheet, 'A1', "IN Tanggal {$tanggal}", true, 14);
            $this->tulis($sheet, 'A3', 'Belum ada nomor seri yang diinput pada tanggal ini.');
        }

        $this->sheetInSisa($book, $in, $dipakai);

        return $book;
    }

    /** Sheet tambahan: sisa OUT yang di-IN kembali pada tanggal yang sama (kalau ada). */
    private function sheetInSisa(Spreadsheet $book, Transaction $in, array &$dipakai): void
    {
        $rows = TransactionItem::query()
            ->join('transactions as t', 't.id', '=', 'transaction_items.transaction_id')
            ->join('transactions as p', 'p.id', '=', 't.parent_id')
            ->join('serials as s', 's.id', '=', 'transaction_items.serial_id')
            ->join('items as i', 'i.id', '=', 's.item_id')
            ->leftJoin('serial_histories as h', function ($j) {
                $j->on('h.transaction_id', '=', 'transaction_items.transaction_id')
                    ->on('h.serial_id', '=', 'transaction_items.serial_id')
                    ->where('h.action', '=', 'return');
            })
            ->leftJoin('users as u', 'u.id', '=', 'h.created_by')
            ->where('t.type', 'return')
            ->where('t.trx_date', $in->trx_date->toDateString())
            ->whereNull('transaction_items.voided_at')
            ->select(
                'transaction_items.cs',
                'transaction_items.pid',
                'transaction_items.karung',
                's.serial_no',
                'i.name as item_name',
                'p.do_no as do_asal',
                'h.created_at as waktu_input',
                'u.name as pelaku',
            )
            ->orderBy('transaction_items.id')
            ->get();

        if ($rows->isEmpty()) {
            return;
        }

        $sheet = $book->createSheet();
        $sheet->setTitle($this->namaSheet('IN Sisa', $dipakai));

        $this->tulis($sheet, 'A1', 'IN Sisa Tanggal ' . $in->trx_date->format('d-m-Y'), true, 14);
        $this->tulis($sheet, 'A2', 'Sisa dari OUT yang dikembalikan ke gudang pada tanggal ini.');
        $this->tulis($sheet, 'A3', 'Diunduh: ' . now()->format('d-m-Y H:i'));

        $this->tabel(
            $sheet,
            5,
            ['No', 'Item', 'No Seri', 'DO Asal', 'CS', 'PID', 'Karung Kembali', 'Waktu Input', 'Diinput Oleh'],
            $rows->map(fn($r) => [
                $r->item_name,
                $r->serial_no,
                preg_replace('/~batal\d+$/', '', (string) $r->do_asal),
                $r->cs,
                $r->pid,
                (int) $r->karung,
                $r->waktu_input ? Carbon::parse($r->waktu_input)->format('d-m-Y H:i') : '',
                $r->pelaku ?? '',
            ])->all(),
            [5 => 'angka'],
            ['Total', $rows->count() . ' nomor seri', '', '', '', (int) $rows->sum('karung'), '', ''],
        );
    }

    // ---------------------------------------------------------------
    // OUT per DO
    // ---------------------------------------------------------------

    public function outPerDo(Transaction $out): Spreadsheet
    {
        $out->loadMissing('tujuan');

        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();

        $nomorDo = preg_replace('/~batal\d+$/', '', (string) $out->do_no);
        $batal = (bool) $out->voided_at;
        $draft = $out->status === 'draft' && ! $batal;

        $sheet->setTitle($this->namaSheet("DO {$nomorDo}", $dipakai));

        $status = $batal ? 'Dibatalkan' : ($draft ? 'Draft (belum diposting)' : 'Posted');
        $oleh = $out->posted_by ? DB::table('users')->where('id', $out->posted_by)->value('name') : null;

        $this->tulis($sheet, 'A1', "OUT - DO {$nomorDo}", true, 14);
        $this->tulis($sheet, 'A2', 'Tanggal: ' . $out->trx_date->format('d-m-Y'));
        $this->tulis($sheet, 'A3', 'Tujuan: ' . ($out->tujuan->name ?? '-'));
        $this->tulis(
            $sheet,
            'A4',
            'Status: ' . $status . ($out->posted_at ? ' (diposting ' . $out->posted_at->format('d-m-Y H:i') . ($oleh ? " oleh {$oleh}" : '') . ')' : ''),
        );
        $this->tulis($sheet, 'A5', 'Catatan: ' . ($out->notes ?: '-'));
        $this->tulis($sheet, 'A6', 'Diunduh: ' . now()->format('d-m-Y H:i'));

        $base = TransactionItem::query()
            ->join('serials as s', 's.id', '=', 'transaction_items.serial_id')
            ->join('items as i', 'i.id', '=', 's.item_id')
            ->where('transaction_items.transaction_id', $out->id);

        // OUT yang dibatalkan tetap menampilkan barisnya sebagai catatan
        if (! $batal) {
            $base->whereNull('transaction_items.voided_at');
        }

        if ($draft) {
            $rows = (clone $base)
                ->select('s.serial_no', 'i.name as item_name', 's.cs', 's.pid', 's.karung')
                ->orderBy('transaction_items.id')
                ->get();

            $this->tabel(
                $sheet,
                8,
                ['No', 'Item', 'No Seri', 'CS', 'PID', 'Karung'],
                $rows->map(fn($r) => [$r->item_name, $r->serial_no, $r->cs, $r->pid, (int) $r->karung])->all(),
                [4 => 'angka'],
                ['Total', $rows->count() . ' nomor seri', '', '', (int) $rows->sum('karung')],
            );

            return $book;
        }

        // sudah diposting: sambungkan IN sisa tiap baris untuk menghitung karung yang benar-benar dimuat
        $rows = (clone $base)
            ->leftJoin('transaction_items as r', function ($j) {
                $j->on('r.source_id', '=', 'transaction_items.id')->whereNull('r.voided_at');
            })
            ->select(
                's.serial_no',
                'i.name as item_name',
                'transaction_items.cs',
                'transaction_items.pid',
                'transaction_items.karung',
                'transaction_items.settled_at',
                'r.id as return_id',
                'r.karung as karung_kembali',
                'r.cs as cs_kembali',
                'r.pid as pid_kembali',
            )
            ->orderBy('transaction_items.id')
            ->get();

        $keluar = 0;
        $kembali = 0;
        $menunggu = 0;
        $data = [];

        foreach ($rows as $r) {
            $k = (int) $r->karung;
            $sisa = $r->return_id ? (int) $r->karung_kembali : 0;
            $keluar += $k;
            $kembali += $sisa;

            if ($r->return_id) {
                $statusSisa = 'IN sisa';
                $lokasiSisa = trim(($r->cs_kembali ?? '') . ' / ' . ($r->pid_kembali ?? ''));
            } elseif ($r->settled_at) {
                $statusSisa = 'Tuntas';
                $lokasiSisa = '';
            } else {
                $statusSisa = 'Menunggu';
                $lokasiSisa = '';
                $menunggu++;
            }

            $data[] = [$r->item_name, $r->serial_no, $r->cs, $r->pid, $k, $sisa, $k - $sisa, $statusSisa, $lokasiSisa];
        }

        $baris = $this->tabel(
            $sheet,
            8,
            ['No', 'Item', 'No Seri', 'CS (sebelum keluar)', 'PID (sebelum keluar)', 'Karung Keluar', 'Sisa Kembali', 'Karung Dimuat', 'Status Sisa', 'Lokasi Sisa (CS / PID)'],
            $data,
            [4 => 'angka', 5 => 'angka', 6 => 'angka'],
            ['Total', count($data) . ' nomor seri', '', '', $keluar, $kembali, $keluar - $kembali, '', ''],
        );

        if ($menunggu > 0) {
            $this->tulis(
                $sheet,
                'A' . ($baris + 2),
                "{$menunggu} nomor seri belum dicek sisanya, jadi karung dimuat untuk baris itu masih sementara (sama dengan karung keluar).",
            );
        }

        return $book;
    }

    // ---------------------------------------------------------------
    // Unduh
    // ---------------------------------------------------------------

    public function unduh(Spreadsheet $book, string $namaFile): StreamedResponse
    {
        $book->setActiveSheetIndex(0);

        $aman = preg_replace('/[^A-Za-z0-9._-]+/', '_', $namaFile);
        $writer = new Xlsx($book);

        return response()->streamDownload(
            function () use ($writer, $book) {
                $writer->save('php://output');
                $book->disconnectWorksheets();
            },
            $aman,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    // ---------------------------------------------------------------
    // Bantuan
    // ---------------------------------------------------------------

    /**
     * Tulis tabel mulai baris $mulai: judul kolom, isi (kolom pertama "No" otomatis), dan baris total.
     *
     * @param array $kolomAngka indeks kolom pada baris data (tanpa kolom No) yang ditulis sebagai angka
     * @return int nomor baris terakhir yang terisi (baris total)
     */
    private function tabel(Worksheet $sheet, int $mulai, array $judul, array $data, array $kolomAngka, array $total): int
    {
        $jumlahKolom = count($judul);
        $akhirKolom = Coordinate::stringFromColumnIndex($jumlahKolom);

        foreach ($judul as $i => $teks) {
            $this->tulis($sheet, Coordinate::stringFromColumnIndex($i + 1) . $mulai, $teks, true);
        }

        $sheet->getStyle("A{$mulai}:{$akhirKolom}{$mulai}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE9ECEF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);

        $baris = $mulai;

        foreach ($data as $no => $isi) {
            $baris++;
            $this->angka($sheet, "A{$baris}", $no + 1);

            foreach ($isi as $i => $nilai) {
                $sel = Coordinate::stringFromColumnIndex($i + 2) . $baris;

                if (($kolomAngka[$i] ?? null) === 'angka') {
                    $this->angka($sheet, $sel, (int) $nilai);
                } else {
                    $this->tulis($sheet, $sel, (string) ($nilai ?? ''));
                }
            }
        }

        // baris total
        $baris++;

        foreach ($total as $i => $nilai) {
            $sel = Coordinate::stringFromColumnIndex($i + 2) . $baris;

            if (($kolomAngka[$i] ?? null) === 'angka') {
                $this->angka($sheet, $sel, (int) $nilai, true);
            } else {
                $this->tulis($sheet, $sel, (string) $nilai, true);
            }
        }

        $sheet->getStyle("A{$mulai}:{$akhirKolom}{$baris}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        for ($c = 1; $c <= $jumlahKolom; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }

        $sheet->freezePane('A' . ($mulai + 1));

        return $baris;
    }

    /** Selalu sebagai teks, supaya isi yang diawali "=", "+", "-", atau "@" tidak dibaca sebagai rumus. */
    private function tulis(Worksheet $sheet, string $sel, string $teks, bool $tebal = false, ?int $ukuran = null): void
    {
        $sheet->setCellValueExplicit($sel, $teks, DataType::TYPE_STRING);

        if ($tebal || $ukuran) {
            $font = $sheet->getStyle($sel)->getFont();
            $font->setBold($tebal);

            if ($ukuran) {
                $font->setSize($ukuran);
            }
        }
    }

    private function angka(Worksheet $sheet, string $sel, int $nilai, bool $tebal = false): void
    {
        $sheet->setCellValueExplicit($sel, $nilai, DataType::TYPE_NUMERIC);

        if ($tebal) {
            $sheet->getStyle($sel)->getFont()->setBold(true);
        }
    }

    /** Nama sheet Excel: maksimal 31 karakter, tanpa \ / ? * [ ] :, dan unik. */
    private function namaSheet(string $nama, ?array &$dipakai): string
    {
        $dipakai ??= [];

        $nama = trim(preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $nama), " '");
        $nama = mb_substr($nama !== '' ? $nama : 'Sheet', 0, 31);

        $dasar = $nama;
        $urut = 2;

        while (in_array(mb_strtolower($nama), $dipakai, true)) {
            $akhiran = ' (' . $urut++ . ')';
            $nama = mb_substr($dasar, 0, 31 - mb_strlen($akhiran)) . $akhiran;
        }

        $dipakai[] = mb_strtolower($nama);

        return $nama;
    }
}
