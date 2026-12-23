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
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pembuat file Excel:
 *  - inHarian(): IN satu tanggal. Satu sheet, item berurutan ke bawah (pita nama item + subtotal), kolom "Diinput Oleh" per baris (+ sheet "IN Sisa" kalau ada).
 *  - outPerDo(): satu DO. Siap cetak A4 portrait, lebar kolom dipaskan ke 1 halaman.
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
        $tanggal = $in->trx_date->format("d-m-Y");

        $rows = TransactionItem::query()
            ->join("serials as s", "s.id", "=", "transaction_items.serial_id")
            ->join("items as i", "i.id", "=", "s.item_id")
            ->leftJoin("serial_histories as h", function ($j) {
                $j->on(
                    "h.transaction_id",
                    "=",
                    "transaction_items.transaction_id",
                )
                    ->on("h.serial_id", "=", "transaction_items.serial_id")
                    ->where("h.action", "=", "in");
            })
            ->leftJoin("users as u", "u.id", "=", "h.created_by")
            ->where("transaction_items.transaction_id", $in->id)
            ->whereNull("transaction_items.voided_at")
            ->select(
                "transaction_items.id",
                "transaction_items.cs",
                "transaction_items.pid",
                "transaction_items.karung",
                "s.serial_no",
                "i.id as item_id",
                "i.name as item_name",
                "h.created_at as waktu_input",
                "h.created_by as pelaku_id",
                "u.name as pelaku",
            )
            ->orderBy("transaction_items.id")
            ->get();

        $sheet = $book->getActiveSheet();

        if ($rows->isEmpty()) {
            // belum ada nomor seri pada tanggal ini
            $sheet->setTitle("IN");
            $this->tulis($sheet, "A1", "IN Tanggal {$tanggal}", true, 14);
            $this->tulis(
                $sheet,
                "A3",
                "Belum ada nomor seri yang diinput pada tanggal ini.",
            );
        } else {
            $sheet->setTitle($this->namaSheet("IN {$tanggal}", $dipakai));

            // satu halaman: item berurutan (urut nama item), isi tiap item mengikuti urutan input
            $perItem = $rows
                ->groupBy("item_id")
                ->sortBy(
                    fn($g) => mb_strtolower((string) $g->first()->item_name),
                );

            $this->tulis($sheet, "A1", "IN Tanggal {$tanggal}", true, 14);
            $sheet->getRowDimension(1)->setRowHeight(18);
            $this->tulis($sheet, "A3", "Tanggal: {$tanggal}");
            $this->tulis($sheet, "A4", "Jumlah item: " . $perItem->count());
            $this->tulis(
                $sheet,
                "E3",
                "Diunduh: " . now()->format("d-m-Y H:i"),
            );

            $this->headerTabel($sheet, [
                "No",
                "No Seri",
                "CS",
                "PID",
                "Karung",
                "Waktu Input",
                "Diinput Oleh",
            ]);

            $baris = 8;

            foreach ($perItem as $isi) {
                $namaItem = $isi->first()->item_name ?: "Tanpa item";

                // pita nama item
                $baris++;
                $this->tulis(
                    $sheet,
                    "A{$baris}",
                    "{$namaItem} ({$isi->count()} nomor seri)",
                    true,
                );
                $sheet->mergeCells("A{$baris}:G{$baris}");
                $sheet
                    ->getStyle("A{$baris}:G{$baris}")
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB("FFE9ECEF");

                foreach ($isi->values() as $no => $r) {
                    $baris++;

                    $this->angka($sheet, "A{$baris}", $no + 1);
                    $this->tulis($sheet, "B{$baris}", (string) $r->serial_no);
                    $this->tulis($sheet, "C{$baris}", (string) ($r->cs ?? ""));
                    $this->tulis($sheet, "D{$baris}", (string) ($r->pid ?? ""));
                    $this->angka($sheet, "E{$baris}", (int) $r->karung);
                    $this->tulis(
                        $sheet,
                        "F{$baris}",
                        $r->waktu_input
                            ? Carbon::parse($r->waktu_input)->format(
                                "d-m-Y H:i",
                            )
                            : "",
                    );
                    $this->tulis(
                        $sheet,
                        "G{$baris}",
                        (string) ($r->pelaku ?: "-"),
                    );
                }

                // subtotal item
                $baris++;
                $this->tulis($sheet, "B{$baris}", "Subtotal", true);
                $this->tulis(
                    $sheet,
                    "C{$baris}",
                    $isi->count() . " nomor seri",
                    true,
                );
                $this->angka(
                    $sheet,
                    "E{$baris}",
                    (int) $isi->sum("karung"),
                    true,
                );
            }

            // total keseluruhan
            $baris++;
            $this->tulis($sheet, "B{$baris}", "Total", true);
            $this->tulis(
                $sheet,
                "C{$baris}",
                $rows->count() . " nomor seri",
                true,
            );
            $this->angka($sheet, "E{$baris}", (int) $rows->sum("karung"), true);

            $sheet->getStyle("A9:G{$baris}")->applyFromArray([
                "borders" => [
                    "allBorders" => ["borderStyle" => Border::BORDER_THIN],
                ],
            ]);

            foreach (
                [
                    "A" => 7.8,
                    "B" => 16.4,
                    "C" => 14,
                    "D" => 13.2,
                    "E" => 11.2,
                    "F" => 18,
                    "G" => 16,
                ]
                as $kol => $lebar
            ) {
                $sheet
                    ->getColumnDimension($kol)
                    ->setAutoSize(false)
                    ->setWidth($lebar);
            }

            $sheet->freezePane("A9");

            $this->aturCetakPotret(
                $sheet,
                "A1:G{$baris}",
                7,
                8,
                "IN {$tanggal}",
            );
        }

        $this->sheetInSisa($book, $in, $dipakai);

        return $book;
    }

    /** Sheet tambahan: sisa OUT yang di-IN kembali pada tanggal yang sama (kalau ada). */
    private function sheetInSisa(
        Spreadsheet $book,
        Transaction $in,
        array &$dipakai,
    ): void {
        $rows = TransactionItem::query()
            ->join(
                "transactions as t",
                "t.id",
                "=",
                "transaction_items.transaction_id",
            )
            ->join("transactions as p", "p.id", "=", "t.parent_id")
            ->join("serials as s", "s.id", "=", "transaction_items.serial_id")
            ->join("items as i", "i.id", "=", "s.item_id")
            ->leftJoin("serial_histories as h", function ($j) {
                $j->on(
                    "h.transaction_id",
                    "=",
                    "transaction_items.transaction_id",
                )
                    ->on("h.serial_id", "=", "transaction_items.serial_id")
                    ->where("h.action", "=", "return");
            })
            ->leftJoin("users as u", "u.id", "=", "h.created_by")
            ->where("t.type", "return")
            ->where("t.trx_date", $in->trx_date->toDateString())
            ->whereNull("transaction_items.voided_at")
            ->select(
                "transaction_items.cs",
                "transaction_items.pid",
                "transaction_items.karung",
                "s.serial_no",
                "i.name as item_name",
                "p.do_no as do_asal",
                "h.created_at as waktu_input",
                "u.name as pelaku",
            )
            ->orderBy("transaction_items.id")
            ->get();

        if ($rows->isEmpty()) {
            return;
        }

        $sheet = $book->createSheet();
        $sheet->setTitle($this->namaSheet("IN Sisa", $dipakai));

        $tanggalSisa = $in->trx_date->format("d-m-Y");

        $this->tulis($sheet, "A1", "IN Sisa Tanggal {$tanggalSisa}", true, 14);
        $sheet->getRowDimension(1)->setRowHeight(18);
        $this->tulis($sheet, "A3", "Tanggal: {$tanggalSisa}");
        $this->tulis(
            $sheet,
            "A4",
            "Sisa dari OUT yang dikembalikan ke gudang pada tanggal ini.",
        );
        $this->tulis($sheet, "G3", "Diunduh: " . now()->format("d-m-Y H:i"));

        $akhir = $this->tabel(
            $sheet,
            [
                "No",
                "Item",
                "No Seri",
                "DO Asal",
                "CS",
                "PID",
                "Karung Kembali",
                "Waktu Input",
                "Diinput Oleh",
            ],
            $rows
                ->map(
                    fn($r) => [
                        $r->item_name,
                        $r->serial_no,
                        preg_replace('/~batal\d+$/', "", (string) $r->do_asal),
                        $r->cs,
                        $r->pid,
                        (int) $r->karung,
                        $r->waktu_input
                            ? Carbon::parse($r->waktu_input)->format(
                                "d-m-Y H:i",
                            )
                            : "",
                        $r->pelaku ?? "",
                    ],
                )
                ->all(),
            [5 => "angka"],
            [
                "Total",
                $rows->count() . " nomor seri",
                "",
                "",
                "",
                (int) $rows->sum("karung"),
                "",
                "",
            ],
            [
                "A" => 7.8,
                "B" => 22.2,
                "C" => 16.4,
                "D" => 18,
                "E" => 12,
                "F" => 13.2,
                "G" => 11.2,
                "H" => 18,
                "I" => 16,
            ],
        );

        $this->aturCetakPotret(
            $sheet,
            "A1:I{$akhir}",
            7,
            8,
            "IN Sisa {$tanggalSisa}",
        );
    }

    // ---------------------------------------------------------------
    // OUT per DO
    // ---------------------------------------------------------------

    public function outPerDo(Transaction $out): Spreadsheet
    {
        $out->loadMissing("tujuan");

        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $dipakai = [];

        $nomorDo = preg_replace('/~batal\d+$/', "", (string) $out->do_no);
        $batal = (bool) $out->voided_at;
        $draft = $out->status === "draft" && !$batal;

        $sheet->setTitle($this->namaSheet("DO {$nomorDo}", $dipakai));

        $status = $batal
            ? "Dibatalkan"
            : ($draft
                ? "Draft (belum diposting)"
                : "Posted");
        $oleh = $out->posted_by
            ? DB::table("users")->where("id", $out->posted_by)->value("name")
            : null;

        // ---------- Info DO ----------
        $this->tulis($sheet, "A1", "OUT - DO {$nomorDo}", true, 14);
        $sheet->getRowDimension(1)->setRowHeight(18);

        $this->tulis(
            $sheet,
            "A3",
            "Tanggal: " . $out->trx_date->format("d-m-Y"),
        );
        $this->tulis(
            $sheet,
            "G3",
            "Status: " .
                $status .
                ($out->posted_at
                    ? " (diposting " .
                        $out->posted_at->format("d-m-Y H:i") .
                        ($oleh ? " oleh {$oleh}" : "") .
                        ")"
                    : ""),
        );
        $this->tulis($sheet, "A4", "Tujuan: " . ($out->tujuan->name ?? "-"));
        $this->tulis($sheet, "G4", "Catatan: " . ($out->notes ?: "-"));
        $this->tulis($sheet, "G5", "Diunduh: " . now()->format("d-m-Y H:i"));

        // ---------- Header tabel (2 baris, "Asal" = CS + PID) ----------
        $judul = [
            "A" => "No",
            "B" => "Item",
            "C" => "No Seri",
            "F" => $draft ? "Karung" : "Karung Keluar",
            "G" => "Sisa Kembali",
            "H" => "Karung Dimuat",
            "I" => "Status Sisa",
            "J" => "Lokasi Sisa (CS / PID)",
        ];

        foreach ($judul as $kol => $teks) {
            $this->tulis($sheet, "{$kol}7", $teks, true);
            $sheet->mergeCells("{$kol}7:{$kol}8");
        }

        $this->tulis($sheet, "D7", "Asal", true);
        $sheet->mergeCells("D7:E7");
        $this->tulis($sheet, "D8", "CS", true);
        $this->tulis($sheet, "E8", "PID", true);
        $sheet->getRowDimension(8)->setRowHeight(18);

        $sheet->getStyle("A7:J8")->applyFromArray([
            "font" => ["bold" => true],
            "fill" => [
                "fillType" => Fill::FILL_SOLID,
                "startColor" => ["argb" => "FFF2F2F2"],
            ],
            "alignment" => [
                "horizontal" => Alignment::HORIZONTAL_CENTER,
                "vertical" => Alignment::VERTICAL_CENTER,
                "wrapText" => true,
            ],
            "borders" => [
                "allBorders" => ["borderStyle" => Border::BORDER_THIN],
            ],
        ]);

        // ---------- Data ----------
        $base = TransactionItem::query()
            ->join("serials as s", "s.id", "=", "transaction_items.serial_id")
            ->join("items as i", "i.id", "=", "s.item_id")
            ->where("transaction_items.transaction_id", $out->id);

        // OUT yang dibatalkan tetap menampilkan barisnya sebagai catatan
        if (!$batal) {
            $base->whereNull("transaction_items.voided_at");
        }

        $keluar = 0;
        $kembali = 0;
        $menunggu = 0;
        $data = [];

        if ($draft) {
            // draft: nilai sekarang dari nomor seri, belum ada sisa
            $rows = (clone $base)
                ->select(
                    "s.serial_no",
                    "i.name as item_name",
                    "s.cs",
                    "s.pid",
                    "s.karung",
                )
                ->orderBy("transaction_items.id")
                ->get();

            foreach ($rows as $r) {
                $k = (int) $r->karung;
                $keluar += $k;

                $data[] = [
                    $r->item_name,
                    $r->serial_no,
                    $r->cs,
                    $r->pid,
                    $k,
                    0,
                    $k,
                    "-",
                    "",
                ];
            }
        } else {
            // sudah diposting: sambungkan IN sisa tiap baris untuk menghitung karung yang benar-benar dimuat
            $rows = (clone $base)
                ->leftJoin("transaction_items as r", function ($j) {
                    $j->on(
                        "r.source_id",
                        "=",
                        "transaction_items.id",
                    )->whereNull("r.voided_at");
                })
                ->select(
                    "s.serial_no",
                    "i.name as item_name",
                    "transaction_items.cs",
                    "transaction_items.pid",
                    "transaction_items.karung",
                    "transaction_items.settled_at",
                    "r.id as return_id",
                    "r.karung as karung_kembali",
                    "r.cs as cs_kembali",
                    "r.pid as pid_kembali",
                )
                ->orderBy("transaction_items.id")
                ->get();

            foreach ($rows as $r) {
                $k = (int) $r->karung;
                $sisa = $r->return_id ? (int) $r->karung_kembali : 0;
                $keluar += $k;
                $kembali += $sisa;

                if ($r->return_id) {
                    $statusSisa = "IN sisa";
                    $lokasiSisa = trim(
                        ($r->cs_kembali ?: "-") .
                            " / " .
                            ($r->pid_kembali ?: "-"),
                    );
                } elseif ($r->settled_at) {
                    $statusSisa = "Tuntas";
                    $lokasiSisa = "";
                } else {
                    $statusSisa = "Menunggu";
                    $lokasiSisa = "";
                    $menunggu++;
                }

                $data[] = [
                    $r->item_name,
                    $r->serial_no,
                    $r->cs,
                    $r->pid,
                    $k,
                    $sisa,
                    $k - $sisa,
                    $statusSisa,
                    $lokasiSisa,
                ];
            }
        }

        $baris = 8;

        foreach ($data as $no => $isi) {
            $baris++;

            $this->angka($sheet, "A{$baris}", $no + 1);
            $this->tulis($sheet, "B{$baris}", (string) $isi[0]);
            $this->tulis($sheet, "C{$baris}", (string) $isi[1]); // teks, supaya angka nol di depan tidak hilang
            $this->tulis($sheet, "D{$baris}", (string) ($isi[2] ?? ""));
            $this->tulis($sheet, "E{$baris}", (string) ($isi[3] ?? ""));
            $this->angka($sheet, "F{$baris}", $isi[4]);
            $this->angka($sheet, "G{$baris}", $isi[5]);
            $this->angka($sheet, "H{$baris}", $isi[6]);
            $this->tulis($sheet, "I{$baris}", (string) $isi[7]);
            $this->tulis($sheet, "J{$baris}", (string) $isi[8]);
        }

        // ---------- Total ----------
        $baris++;

        $this->tulis($sheet, "B{$baris}", "Total", true);
        $this->tulis($sheet, "C{$baris}", count($data) . " nomor seri", true);
        $this->angka($sheet, "F{$baris}", $keluar, true);
        $this->angka($sheet, "G{$baris}", $kembali, true);
        $this->angka($sheet, "H{$baris}", $keluar - $kembali, true);

        $sheet->getStyle("A9:J{$baris}")->applyFromArray([
            "borders" => [
                "allBorders" => ["borderStyle" => Border::BORDER_THIN],
            ],
        ]);

        $akhir = $baris;

        if ($menunggu > 0) {
            $akhir = $baris + 2;

            $this->tulis(
                $sheet,
                "A{$akhir}",
                "{$menunggu} nomor seri belum dicek sisanya, jadi karung dimuat untuk baris itu masih sementara (sama dengan karung keluar).",
            );
            $sheet->mergeCells("A{$akhir}:J{$akhir}");
            $sheet
                ->getStyle("A{$akhir}")
                ->getAlignment()
                ->setWrapText(true)
                ->setVertical(Alignment::VERTICAL_TOP);
            $sheet->getRowDimension($akhir)->setRowHeight(30);
        }

        // ---------- Lebar kolom (tetap, supaya muat 1 halaman saat dicetak) ----------
        foreach (
            [
                "A" => 7.8,
                "B" => 22.2,
                "C" => 16.4,
                "D" => 15.6,
                "E" => 13.2,
                "F" => 11.2,
                "G" => 8.3,
                "H" => 9.3,
                "I" => 16.3,
                "J" => 11.9,
            ]
            as $kol => $lebar
        ) {
            $sheet
                ->getColumnDimension($kol)
                ->setAutoSize(false)
                ->setWidth($lebar);
        }

        $sheet->freezePane("A9");

        $this->aturCetakPotret($sheet, "A1:J{$akhir}", 7, 8, "DO {$nomorDo}");

        return $book;
    }

    // ---------------------------------------------------------------
    // Unduh
    // ---------------------------------------------------------------

    public function unduh(Spreadsheet $book, string $namaFile): StreamedResponse
    {
        $book->setActiveSheetIndex(0);

        $aman = preg_replace("/[^A-Za-z0-9._-]+/", "_", $namaFile);
        $writer = new Xlsx($book);

        return response()->streamDownload(
            function () use ($writer, $book) {
                $writer->save("php://output");
                $book->disconnectWorksheets();
            },
            $aman,
            [
                "Content-Type" =>
                    "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
            ],
        );
    }

    // ---------------------------------------------------------------
    // Bantuan
    // ---------------------------------------------------------------

    /**
     * Pengaturan cetak: A4 portrait, semua kolom dipaskan ke lebar 1 halaman.
     * Tinggi otomatis: kalau barisnya banyak lanjut ke halaman berikutnya (judul tabel diulang),
     * tidak diperkecil sampai tidak terbaca. Ganti setFitToHeight(0) jadi (1) kalau harus selalu 1 halaman.
     */
    private function aturCetakPotret(
        Worksheet $sheet,
        string $area,
        int $judulAwal,
        int $judulAkhir,
        string $footerKiri,
    ): void {
        $ps = $sheet->getPageSetup();
        $ps->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
        $ps->setPaperSize(PageSetup::PAPERSIZE_A4);
        $ps->setFitToPage(true);
        $ps->setFitToWidth(1);
        $ps->setFitToHeight(0);
        $ps->setHorizontalCentered(true);
        $ps->setPrintArea($area);
        $ps->setRowsToRepeatAtTopByStartAndEnd($judulAwal, $judulAkhir);

        $sheet
            ->getPageMargins()
            ->setLeft(0.4)
            ->setRight(0.4)
            ->setTop(0.5)
            ->setBottom(0.6);

        $sheet
            ->getHeaderFooter()
            ->setOddFooter(
                "&L&8" .
                    str_replace("&", "&&", $footerKiri) .
                    "&R&8Halaman &P dari &N",
            );
    }

    /**
     * Tulis tabel dengan tata letak yang sama seperti OUT: judul kolom di baris 7-8 (digabung ke bawah,
     * abu-abu muda), isi mulai baris 9 (kolom pertama "No" otomatis), lalu baris total.
     * Lebar kolom tetap (tidak auto-size) supaya muat 1 halaman saat dicetak.
     *
     * @param array $kolomAngka indeks kolom pada baris data (tanpa kolom No) yang ditulis sebagai angka
     * @param array $lebar      lebar tiap kolom, mis. ['A' => 7.8, 'B' => 22.2, ...]
     * @return int nomor baris terakhir yang terisi (baris total)
     */
    private function tabel(
        Worksheet $sheet,
        array $judul,
        array $data,
        array $kolomAngka,
        array $total,
        array $lebar,
    ): int {
        $jumlahKolom = count($judul);
        $akhirKolom = Coordinate::stringFromColumnIndex($jumlahKolom);

        $this->headerTabel($sheet, $judul);

        $baris = 8;

        foreach ($data as $no => $isi) {
            $baris++;
            $this->angka($sheet, "A{$baris}", $no + 1);

            foreach ($isi as $i => $nilai) {
                $sel = Coordinate::stringFromColumnIndex($i + 2) . $baris;

                if (($kolomAngka[$i] ?? null) === "angka") {
                    $this->angka($sheet, $sel, (int) $nilai);
                } else {
                    $this->tulis($sheet, $sel, (string) ($nilai ?? ""));
                }
            }
        }

        // baris total
        $baris++;

        foreach ($total as $i => $nilai) {
            $sel = Coordinate::stringFromColumnIndex($i + 2) . $baris;

            if (($kolomAngka[$i] ?? null) === "angka") {
                $this->angka($sheet, $sel, (int) $nilai, true);
            } else {
                $this->tulis($sheet, $sel, (string) $nilai, true);
            }
        }

        $sheet->getStyle("A9:{$akhirKolom}{$baris}")->applyFromArray([
            "borders" => [
                "allBorders" => ["borderStyle" => Border::BORDER_THIN],
            ],
        ]);

        foreach ($lebar as $kol => $nilaiLebar) {
            $sheet
                ->getColumnDimension($kol)
                ->setAutoSize(false)
                ->setWidth($nilaiLebar);
        }

        $sheet->freezePane("A9");

        return $baris;
    }

    /** Judul kolom di baris 7-8 (digabung ke bawah, abu-abu muda, bergaris). */
    private function headerTabel(Worksheet $sheet, array $judul): void
    {
        $akhirKolom = Coordinate::stringFromColumnIndex(count($judul));

        foreach ($judul as $i => $teks) {
            $kol = Coordinate::stringFromColumnIndex($i + 1);
            $this->tulis($sheet, "{$kol}7", $teks, true);
            $sheet->mergeCells("{$kol}7:{$kol}8");
        }

        $sheet->getRowDimension(8)->setRowHeight(18);

        $sheet->getStyle("A7:{$akhirKolom}8")->applyFromArray([
            "font" => ["bold" => true],
            "fill" => [
                "fillType" => Fill::FILL_SOLID,
                "startColor" => ["argb" => "FFF2F2F2"],
            ],
            "alignment" => [
                "horizontal" => Alignment::HORIZONTAL_CENTER,
                "vertical" => Alignment::VERTICAL_CENTER,
                "wrapText" => true,
            ],
            "borders" => [
                "allBorders" => ["borderStyle" => Border::BORDER_THIN],
            ],
        ]);
    }

    /** Selalu sebagai teks, supaya isi yang diawali "=", "+", "-", atau "@" tidak dibaca sebagai rumus. */
    private function tulis(
        Worksheet $sheet,
        string $sel,
        string $teks,
        bool $tebal = false,
        ?int $ukuran = null,
    ): void {
        $sheet->setCellValueExplicit($sel, $teks, DataType::TYPE_STRING);

        if ($tebal || $ukuran) {
            $font = $sheet->getStyle($sel)->getFont();
            $font->setBold($tebal);

            if ($ukuran) {
                $font->setSize($ukuran);
            }
        }
    }

    private function angka(
        Worksheet $sheet,
        string $sel,
        int $nilai,
        bool $tebal = false,
    ): void {
        $sheet->setCellValueExplicit($sel, $nilai, DataType::TYPE_NUMERIC);

        if ($tebal) {
            $sheet->getStyle($sel)->getFont()->setBold(true);
        }
    }

    /** Nama sheet Excel: maksimal 31 karakter, tanpa \ / ? * [ ] :, dan unik. */
    private function namaSheet(string $nama, ?array &$dipakai): string
    {
        $dipakai ??= [];

        $nama = trim(preg_replace("/[\\\\\/\?\*\[\]:]/u", " ", $nama), " '");
        $nama = mb_substr($nama !== "" ? $nama : "Sheet", 0, 31);

        $dasar = $nama;
        $urut = 2;

        while (in_array(mb_strtolower($nama), $dipakai, true)) {
            $akhiran = " (" . $urut++ . ")";
            $nama = mb_substr($dasar, 0, 31 - mb_strlen($akhiran)) . $akhiran;
        }

        $dipakai[] = mb_strtolower($nama);

        return $nama;
    }
}
