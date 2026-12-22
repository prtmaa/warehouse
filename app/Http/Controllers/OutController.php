<?php

namespace App\Http\Controllers;

use App\Models\Serial;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\Warehouse\Akses;
use App\Services\Warehouse\OutService;
use Illuminate\Http\Request;

class OutController extends Controller
{
    public function __construct(private OutService $service) {}

    /** Halaman awal: buat draft OUT + daftar semua OUT. */
    public function index()
    {
        return view("out.index", ["bolehInput" => Akses::bolehInput()]);
    }

    /** DataTables daftar OUT. Filter status: draft | posted | batal (kosong = semua). */
    public function data(Request $request)
    {
        $aktif = function ($q) {
            $q->whereNull("transaction_items.voided_at");
        };

        $out = Transaction::where("type", "out")
            ->leftJoin("tujuan as tj", "tj.id", "=", "transactions.tujuan_id")
            ->withCount(["items as items_count" => $aktif])
            ->withSum(["items as total_karung" => $aktif], "karung")
            // karung yang sudah di-IN sisa dari OUT ini (return yang masih berlaku)
            ->selectRaw(
                "(SELECT COALESCE(SUM(r.karung), 0) FROM transaction_items r " .
                    "JOIN transaction_items o ON o.id = r.source_id " .
                    "WHERE o.transaction_id = transactions.id " .
                    "AND r.voided_at IS NULL AND o.voided_at IS NULL) AS total_kembali",
            )
            ->addSelect("tj.name as tujuan_nama")
            ->with("creator:id,name");

        $filter = $request->input("status");

        if ($filter === "draft") {
            $out->where("status", "draft")->whereNull("voided_at");
        } elseif ($filter === "posted") {
            $out->where("status", "posted")->whereNull("voided_at");
        } elseif ($filter === "batal") {
            $out->whereNotNull("voided_at");
        }

        $bolehInput = Akses::bolehInput();

        return datatables()
            ->of($out)
            ->addIndexColumn()
            ->editColumn("trx_date", fn($t) => $t->trx_date->format("d-m-Y"))
            ->editColumn("do_no", fn($t) => e(self::tampilDo($t)))
            ->addColumn("karung_txt", function ($t) {
                $keluar = (int) $t->total_karung;
                $kembali = (int) $t->total_kembali;

                // draft belum keluar; OUT posted: yang dimuat = keluar dikurangi sisa
                if ($t->status !== "posted" || $kembali === 0) {
                    return (string) $keluar;
                }

                return $keluar -
                    $kembali .
                    ' <small class="text-muted">(keluar ' .
                    $keluar .
                    ", sisa " .
                    $kembali .
                    ")</small>";
            })
            ->addColumn("status_label", fn($t) => self::badge($t))
            ->addColumn("oleh", fn($t) => e($t->creator->name ?? "-"))
            ->addColumn("aksi", function ($t) use ($bolehInput) {
                $tombol =
                    '<a href="' .
                    route("out.show", $t->id) .
                    '" class="btn btn-sm btn-primary btn-flat"><i class="fa fa-folder-open"></i> Buka</a>';

                if ($bolehInput && $t->status === "draft" && !$t->voided_at) {
                    $tombol .=
                        ' <button type="button" class="btn btn-sm btn-danger btn-flat btn-hapus-draft" data-url="' .
                        e(route("out.destroy", $t->id)) .
                        '" data-do="' .
                        e($t->do_no) .
                        '"><i class="fa fa-trash"></i></button>';
                }

                return $tombol;
            })
            ->rawColumns(["status_label", "karung_txt", "aksi"])
            ->make(true);
    }

    /** Buat draft OUT (tanggal dan tujuan dari master). Nomor DO dibuat otomatis. Belum ada nomor seri. */
    public function store(Request $request)
    {
        Akses::pastikanBolehInput();

        $data = $request->validate($this->aturan(), $this->pesan());

        $out = $this->service->createDraft($data);

        return response()->json([
            "pesan" => "Draft OUT dibuat",
            "url" => route("out.show", $out->id),
        ]);
    }

    /** Halaman satu OUT: draft (isi nomor seri, posting) atau posted (hanya lihat). */
    public function show(Transaction $transaction)
    {
        abort_unless($transaction->type === "out", 404);

        $transaction->loadMissing("tujuan");

        return view("out.show", [
            "out" => $transaction,
            "nomorDo" => self::tampilDo($transaction),
            "bolehInput" => Akses::bolehInput(),
            "bolehKoreksi" => Akses::bolehKoreksi(),
        ]);
    }

    /** DataTables nomor seri dalam satu OUT. Draft: nilai sekarang. Posted: snapshot saat keluar. */
    public function serialData(Transaction $transaction)
    {
        abort_unless($transaction->type === "out", 404);

        $draft = $transaction->status === "draft";

        $base = TransactionItem::query()
            ->join("serials", "serials.id", "=", "transaction_items.serial_id")
            ->join("items", "items.id", "=", "serials.item_id")
            ->where("transaction_items.transaction_id", $transaction->id);

        // OUT yang dibatalkan tetap menampilkan barisnya sebagai catatan
        if (!$transaction->voided_at) {
            $base->whereNull("transaction_items.voided_at");
        }

        // Setelah posting: sambungkan IN sisa (return) tiap baris untuk menghitung karung yang benar-benar dimuat
        if (!$draft) {
            $base->leftJoin("transaction_items as r", function ($j) {
                $j->on("r.source_id", "=", "transaction_items.id")->whereNull(
                    "r.voided_at",
                );
            });
        }

        if ($draft) {
            $totalKeluar = (int) (clone $base)->sum("serials.karung");
            $totalKembali = 0;
            $menunggu = 0;
        } else {
            $totalKeluar = (int) (clone $base)->sum("transaction_items.karung");
            $totalKembali = (int) (clone $base)->sum("r.karung");
            $menunggu = $transaction->voided_at
                ? 0
                : (clone $base)
                    ->whereNull("r.id")
                    ->whereNull("transaction_items.settled_at")
                    ->count();
        }

        // yang dimuat = keluar dikurangi sisa yang kembali
        $totalKarung = $totalKeluar - $totalKembali;

        $kolom = [
            "transaction_items.id",
            "serials.serial_no",
            "serials.kode_produksi",
            "items.name as item_name",
            $draft ? "serials.cs as cs" : "transaction_items.cs as cs",
            $draft ? "serials.pid as pid" : "transaction_items.pid as pid",
            $draft
                ? "serials.karung as karung"
                : "transaction_items.karung as karung",
        ];

        if (!$draft) {
            $kolom = array_merge($kolom, [
                "transaction_items.settled_at",
                "r.id as return_id",
                "r.karung as karung_kembali",
                "r.cs as cs_kembali",
                "r.pid as pid_kembali",
            ]);
        }

        $rows = (clone $base)
            ->select($kolom)
            ->orderByDesc("transaction_items.id");

        $bolehInput = Akses::bolehInput();

        return datatables()
            ->of($rows)
            ->addIndexColumn()
            ->addColumn("aksi", function ($r) use (
                $transaction,
                $draft,
                $bolehInput,
            ) {
                if (!$draft || !$bolehInput) {
                    return "";
                }

                return '<button type="button" class="btn btn-sm btn-danger btn-flat btn-hapus-baris" data-url="' .
                    e(route("out.removeSerial", [$transaction->id, $r->id])) .
                    '" data-serial="' .
                    e($r->serial_no) .
                    '"><i class="fa fa-trash"></i></button>';
            })
            ->addColumn(
                "kembali_txt",
                fn($r) => $draft
                    ? ""
                    : ($r->return_id
                        ? (string) (int) $r->karung_kembali
                        : "-"),
            )
            ->addColumn("dimuat", function ($r) use ($draft) {
                if ($draft) {
                    return "";
                }

                $n = (int) $r->karung - (int) ($r->karung_kembali ?? 0);

                // sisa belum dicek: angka masih sementara (sama dengan karung keluar)
                return !$r->return_id && !$r->settled_at
                    ? $n . ' <small class="text-muted">(sementara)</small>'
                    : "<b>" . $n . "</b>";
            })
            ->addColumn(
                "status_sisa",
                fn($r) => $draft ? "" : self::labelSisa($r),
            )
            ->rawColumns(["dimuat", "status_sisa", "aksi"])
            ->with([
                "total_karung" => $totalKarung, // draft: karung di draft. Posted: karung dimuat
                "total_keluar" => $totalKeluar,
                "total_kembali" => $totalKembali,
                "menunggu" => $menunggu,
            ])
            ->make(true);
    }

    /** Saran nomor seri atau PID (yang ada di gudang dan belum masuk draft OUT mana pun). */
    public function cari(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->type === "out", 404);

        $q = trim((string) $request->input("q"));

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $q = addcslashes($q, "%_\\");

        $hasil = Serial::with("item:id,name")
            ->where("status", "in")
            ->where(
                fn($w) => $w
                    ->where("serial_no", "like", $q . "%")
                    ->orWhere("pid", "like", $q . "%")
                    ->orWhere("kode_produksi", "like", $q . "%"),
            )
            ->whereNotExists(function ($sub) {
                $sub->selectRaw(1)
                    ->from("transaction_items as ti")
                    ->join(
                        "transactions as t",
                        "t.id",
                        "=",
                        "ti.transaction_id",
                    )
                    ->whereColumn("ti.serial_id", "serials.id")
                    ->where("t.type", "out")
                    ->where("t.status", "draft")
                    ->whereNull("t.voided_at");
            })
            ->orderBy("pid")
            ->orderBy("serial_no")
            ->limit(10)
            ->get();

        return response()->json(
            $hasil->map(
                fn($s) => [
                    "serial_no" => $s->serial_no,
                    "label" =>
                        "{$s->item->name} | CS {$s->cs} / PID {$s->pid}" .
                        ($s->kode_produksi
                            ? " / Kode {$s->kode_produksi}"
                            : "") .
                        " | {$s->karung} karung",
                ],
            ),
        );
    }

    /** Tambah satu nomor seri ke draft (ketik atau scan lalu Enter). */
    public function addSerial(Request $request, Transaction $transaction)
    {
        Akses::pastikanBolehInput();
        abort_unless($transaction->type === "out", 404);

        $data = $request->validate(
            ["serial_no" => "required|string|max:100"],
            ["serial_no.required" => "Nomor seri wajib diisi."],
        );

        $this->service->addSerials($transaction, [$data["serial_no"]]);

        // input bisa nomor seri atau PID, jadi ambil dari baris yang baru ditambahkan
        $serial = $transaction
            ->items()
            ->with("serial.item:id,name")
            ->orderByDesc("id")
            ->first()?->serial;

        return response()->json([
            "pesan" => "Ditambahkan",
            "serial" => $serial
                ? "{$serial->serial_no} ({$serial->item->name}, {$serial->karung} karung)"
                : $data["serial_no"],
        ]);
    }

    public function removeSerial(
        Transaction $transaction,
        TransactionItem $baris,
    ) {
        Akses::pastikanBolehInput();
        abort_unless(
            $transaction->type === "out" &&
                (int) $baris->transaction_id === (int) $transaction->id,
            404,
        );

        $this->service->removeSerial($transaction, $baris->id);

        return response()->json("Nomor seri dikeluarkan dari draft", 200);
    }

    /** Ubah tanggal, tujuan, catatan (hanya selama draft). Nomor DO tetap. */
    public function update(Request $request, Transaction $transaction)
    {
        Akses::pastikanBolehInput();
        abort_unless($transaction->type === "out", 404);

        $data = $request->validate($this->aturan(), $this->pesan());

        $this->service->updateDraft($transaction, $data);

        return response()->json("Draft OUT berhasil diubah", 200);
    }

    /** Posting: barang benar-benar keluar. */
    public function post(Transaction $transaction)
    {
        Akses::pastikanBolehInput();
        abort_unless($transaction->type === "out", 404);

        $this->service->post($transaction);

        return response()->json("OUT berhasil diposting", 200);
    }

    /** Hapus draft (belum ada efek ke stok). */
    public function destroy(Transaction $transaction)
    {
        Akses::pastikanBolehInput();
        abort_unless($transaction->type === "out", 404);

        $this->service->deleteDraft($transaction);

        return response()->json("Draft OUT berhasil dihapus", 200);
    }

    // ---------------------------------------------------------------

    private function aturan(): array
    {
        return [
            "trx_date" => "required|date",
            "tujuan_id" => "required|integer|exists:tujuan,id",
            "notes" => "nullable|string|max:500",
        ];
    }

    private function pesan(): array
    {
        return [
            "trx_date.required" => "Tanggal wajib diisi.",
            "trx_date.date" => "Format tanggal tidak valid.",
            "tujuan_id.required" => "Tujuan wajib dipilih.",
            "tujuan_id.exists" => "Tujuan tidak ditemukan di master.",
        ];
    }

    /** Nomor DO untuk tampilan: akhiran "~batal{id}" dari pembatalan disembunyikan. */
    public static function tampilDo(Transaction $t): string
    {
        return preg_replace("/~batal\d+$/", "", (string) $t->do_no);
    }

    /** Status sisa satu baris OUT yang sudah diposting. */
    private static function labelSisa($r): string
    {
        if ($r->return_id) {
            return '<span class="badge badge-success">IN sisa ' .
                (int) $r->karung_kembali .
                ' karung</span><br><small class="text-muted">ke ' .
                e($r->cs_kembali) .
                " / " .
                e($r->pid_kembali) .
                "</small>";
        }

        return $r->settled_at
            ? '<span class="badge badge-secondary">Tuntas</span>'
            : '<span class="badge badge-warning">Menunggu</span>';
    }

    private static function badge(Transaction $t): string
    {
        if ($t->voided_at) {
            return '<span class="badge badge-secondary">Dibatalkan</span>';
        }

        return $t->status === "draft"
            ? '<span class="badge badge-warning">Draft</span>'
            : '<span class="badge badge-success">Posted</span>';
    }
}
