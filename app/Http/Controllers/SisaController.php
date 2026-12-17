<?php

namespace App\Http\Controllers;

use App\Models\Serial;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\Warehouse\Akses;
use App\Services\Warehouse\ReturnService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * IN sisa per DO: daftar DO (OUT yang sudah diposting) -> buka satu DO -> per nomor seri:
 * menunggu -> IN sisa (sekali), atau ditandai tuntas (tidak ada sisa).
 */
class SisaController extends Controller
{
    public function __construct(private ReturnService $service) {}

    /** Halaman daftar DO beserta ringkasan sisanya. */
    public function index()
    {
        $menunggu = $this->query()
            ->whereNull("r.id")
            ->whereNull("transaction_items.settled_at");

        $tertua = (clone $menunggu)->min("transactions.trx_date");

        return view("sisa.index", [
            "jumlahDo" => (clone $menunggu)
                ->distinct()
                ->count("transactions.id"),
            "jumlahSerial" => (clone $menunggu)->count(),
            "tertua" => $tertua ? Carbon::parse($tertua) : null,
            "umurTertua" => $tertua
                ? self::umurHari(Carbon::parse($tertua))
                : null,
        ]);
    }

    /** DataTables daftar DO. Filter status: menunggu (masih ada yang belum dicek) | selesai | semua. */
    public function data(Request $request)
    {
        $out = Transaction::where("type", "out")
            ->leftJoin("tujuan as tj", "tj.id", "=", "transactions.tujuan_id")
            ->where("status", "posted")
            ->whereNull("voided_at")
            ->withCount([
                "items as items_count" => function ($q) {
                    $q->whereNull("transaction_items.voided_at");
                },
                "items as kembali_count" => function ($q) {
                    $q->whereNull("transaction_items.voided_at")->whereHas(
                        "returnItem",
                    );
                },
                "items as tuntas_count" => function ($q) {
                    $q->whereNull("transaction_items.voided_at")->whereNotNull(
                        "transaction_items.settled_at",
                    );
                },
            ])
            ->addSelect("tj.name as tujuan_nama");

        $masihMenunggu = function ($q) {
            $q->whereNull("transaction_items.voided_at")
                ->whereNull("transaction_items.settled_at")
                ->whereDoesntHave("returnItem");
        };

        $filter = $request->input("status", "menunggu");

        if ($filter === "menunggu") {
            $out->whereHas("items", $masihMenunggu);
        } elseif ($filter === "selesai") {
            $out->whereDoesntHave("items", $masihMenunggu);
        }

        $sisaMenunggu = fn($t) => max(
            0,
            (int) $t->items_count -
                (int) $t->kembali_count -
                (int) $t->tuntas_count,
        );

        return datatables()
            ->of($out)
            ->addIndexColumn()
            ->editColumn("trx_date", fn($t) => $t->trx_date->format("d-m-Y"))
            ->editColumn("do_no", fn($t) => e($t->do_no))
            ->addColumn("menunggu_count", $sisaMenunggu)
            ->addColumn(
                "umur",
                fn($t) => $sisaMenunggu($t) > 0
                    ? self::umurHari($t->trx_date)
                    : "-",
            )
            ->addColumn("status_label", function ($t) use ($sisaMenunggu) {
                $n = $sisaMenunggu($t);

                return $n > 0
                    ? '<span class="badge badge-warning">Menunggu ' .
                            $n .
                            "</span>"
                    : '<span class="badge badge-success">Selesai</span>';
            })
            ->addColumn(
                "aksi",
                fn($t) => '<a href="' .
                    route("sisa.show", $t->id) .
                    '" class="btn btn-sm btn-primary btn-flat"><i class="fa fa-folder-open"></i> Buka</a>',
            )
            ->rawColumns(["status_label", "aksi"])
            ->make(true);
    }

    /** Halaman satu DO: nomor serinya beserta status sisa masing-masing. */
    public function show(Transaction $transaction)
    {
        $this->pastikanOutPosted($transaction);

        $transaction->loadMissing("tujuan");

        return view("sisa.show", [
            "out" => $transaction,
            "bolehInput" => Akses::bolehInput(),
            "daftarCs" => Serial::where("status", "in")
                ->whereNotNull("cs")
                ->distinct()
                ->orderBy("cs")
                ->limit(300)
                ->pluck("cs"),
            "daftarPid" => Serial::where("status", "in")
                ->whereNotNull("pid")
                ->distinct()
                ->orderBy("pid")
                ->limit(300)
                ->pluck("pid"),
        ]);
    }

    /** DataTables nomor seri dalam satu DO, beserta hitungan status untuk header. */
    public function rows(Transaction $transaction)
    {
        $this->pastikanOutPosted($transaction);

        $transaction->loadMissing("tujuan");

        $base = $this->query()->where("transactions.id", $transaction->id);

        $total = (clone $base)->count();
        $kembali = (clone $base)->whereNotNull("r.id")->count();
        $tuntas = (clone $base)
            ->whereNull("r.id")
            ->whereNotNull("transaction_items.settled_at")
            ->count();

        $rows = (clone $base)
            ->select(
                "transaction_items.id",
                "transaction_items.karung",
                "transaction_items.cs",
                "transaction_items.pid",
                "transaction_items.settled_at",
                "serials.serial_no",
                "items.name as item_name",
                "r.id as return_id",
                "r.karung as karung_kembali",
                "r.cs as cs_kembali",
                "r.pid as pid_kembali",
            )
            ->orderBy("transaction_items.id");

        $bolehInput = Akses::bolehInput();
        $bolehKoreksi = Akses::bolehKoreksi();

        return datatables()
            ->of($rows)
            ->addIndexColumn()
            ->addColumn(
                "lokasi_lama",
                fn($r) => e(($r->cs ?: "-") . " / " . ($r->pid ?: "-")),
            )
            ->addColumn("status_label", fn($r) => self::labelStatus($r))
            ->addColumn(
                "aksi",
                fn($r) => self::aksiBaris(
                    $r,
                    $transaction,
                    $bolehInput,
                    $bolehKoreksi,
                ),
            )
            ->rawColumns(["status_label", "aksi"])
            ->with([
                "menunggu" => $total - $kembali - $tuntas,
                "kembali" => $kembali,
                "tuntas" => $tuntas,
            ])
            ->make(true);
    }

    /** Catat sisa: karung yang kembali + CS/PID baru (sekali per baris OUT). Tanggal otomatis hari ini. */
    public function store(Request $request, TransactionItem $baris)
    {
        Akses::pastikanBolehInput();

        $request->merge([
            "cs" => preg_replace(
                "/\s+/u",
                " ",
                trim((string) $request->input("cs")),
            ),
            "pid" => preg_replace(
                "/\s+/u",
                " ",
                trim((string) $request->input("pid")),
            ),
        ]);

        $data = $request->validate(
            [
                "karung" => "required|integer|min:1",
                "cs" => "required|string|max:100",
                "pid" => "required|string|max:100",
            ],
            [
                "karung.required" => "Jumlah karung sisa wajib diisi.",
                "karung.integer" => "Jumlah karung harus berupa angka.",
                "karung.min" =>
                    "Jumlah karung sisa minimal 1. Kalau tidak ada sisa, pilih Tuntas.",
                "cs.required" => "CS wajib diisi.",
                "pid.required" => "PID wajib diisi.",
            ],
        );

        $baris->loadMissing("transaction");

        abort_unless(
            $baris->transaction && $baris->transaction->type === "out",
            404,
        );

        $this->service->addSisa($baris->transaction, [
            "trx_date" => now()->toDateString(),
            "out_item_id" => $baris->id,
            "karung" => $data["karung"],
            "cs" => $data["cs"],
            "pid" => $data["pid"],
        ]);

        return response()->json("Sisa berhasil di-IN", 200);
    }

    /** Tandai satu nomor seri tuntas: tidak ada sisa. */
    public function tuntas(TransactionItem $baris)
    {
        Akses::pastikanBolehInput();

        $this->service->tandaiTuntas($baris);

        return response()->json("Ditandai tuntas", 200);
    }

    /** Tandai semua nomor seri yang masih menunggu pada satu DO sebagai tuntas. */
    public function tuntasSemua(Transaction $transaction)
    {
        Akses::pastikanBolehInput();
        $this->pastikanOutPosted($transaction);

        $jumlah = $this->service->tuntasSemua($transaction);

        return response()->json($jumlah . " nomor seri ditandai tuntas", 200);
    }

    /** Batalkan tanda tuntas (admin). */
    public function batalTuntas(TransactionItem $baris)
    {
        $this->service->batalTuntas($baris);

        return response()->json("Tanda tuntas dibatalkan", 200);
    }

    // ---------------------------------------------------------------

    private function pastikanOutPosted(Transaction $t): void
    {
        abort_unless(
            $t->type === "out" && $t->status === "posted" && !$t->voided_at,
            404,
        );
    }

    /** Baris OUT yang masih berlaku (OUT sudah posted dan tidak dibatalkan), beserta return-nya kalau ada. */
    private function query()
    {
        return TransactionItem::query()
            ->join(
                "transactions",
                "transactions.id",
                "=",
                "transaction_items.transaction_id",
            )
            ->join("serials", "serials.id", "=", "transaction_items.serial_id")
            ->join("items", "items.id", "=", "serials.item_id")
            ->leftJoin("transaction_items as r", function ($j) {
                $j->on("r.source_id", "=", "transaction_items.id")->whereNull(
                    "r.voided_at",
                );
            })
            ->where("transactions.type", "out")
            ->where("transactions.status", "posted")
            ->whereNull("transactions.voided_at")
            ->whereNull("transaction_items.voided_at");
    }

    private static function labelStatus($r): string
    {
        if ($r->return_id) {
            $terpakai = (int) $r->karung - (int) $r->karung_kembali;

            return '<span class="badge badge-success">IN sisa ' .
                (int) $r->karung_kembali .
                ' karung</span><br><small class="text-muted">terpakai ' .
                $terpakai .
                " &middot; ke " .
                e($r->cs_kembali) .
                " / " .
                e($r->pid_kembali) .
                "</small>";
        }

        return $r->settled_at
            ? '<span class="badge badge-secondary">Tuntas</span>'
            : '<span class="badge badge-warning">Menunggu</span>';
    }

    private static function aksiBaris(
        $r,
        Transaction $out,
        bool $bolehInput,
        bool $bolehKoreksi,
    ): string {
        if ($r->return_id) {
            return $bolehKoreksi
                ? '<button type="button" class="btn btn-sm btn-danger btn-flat btn-batal-sisa" data-url="' .
                        e(route("koreksi.voidItem", $r->return_id)) .
                        '" data-serial="' .
                        e($r->serial_no) .
                        '"><i class="fa fa-ban"></i> Batalkan</button>'
                : "-";
        }

        if ($r->settled_at) {
            return $bolehKoreksi
                ? '<button type="button" class="btn btn-sm btn-warning btn-flat btn-batal-tuntas" data-url="' .
                        e(route("sisa.batalTuntas", $r->id)) .
                        '" data-serial="' .
                        e($r->serial_no) .
                        '"><i class="fa fa-rotate-left"></i> Batal tuntas</button>'
                : "-";
        }

        if (!$bolehInput) {
            return "-";
        }

        return '<button type="button" class="btn btn-sm btn-primary btn-flat btn-in-sisa"' .
            ' data-url="' .
            e(route("sisa.store", $r->id)) .
            '"' .
            ' data-serial="' .
            e($r->serial_no) .
            '"' .
            ' data-item="' .
            e($r->item_name) .
            '"' .
            ' data-do="' .
            e(preg_replace("/~batal\d+$/", "", (string) $out->do_no)) .
            '"' .
            ' data-tujuan="' .
            e($out->tujuan->name ?? "-") .
            '"' .
            ' data-karung="' .
            (int) $r->karung .
            '"' .
            ' data-cs="' .
            e($r->cs) .
            '"' .
            ' data-pid="' .
            e($r->pid) .
            '"' .
            '><i class="fa fa-rotate-left"></i> IN sisa</button> ' .
            '<button type="button" class="btn btn-sm btn-secondary btn-flat btn-tuntas" data-url="' .
            e(route("sisa.tuntas", $r->id)) .
            '" data-serial="' .
            e($r->serial_no) .
            '" data-karung="' .
            (int) $r->karung .
            '"><i class="fa fa-check"></i> Tuntas</button>';
    }

    /** Jumlah hari sejak tanggal OUT (minimal 0). */
    private static function umurHari(Carbon $tanggal): int
    {
        $selisih =
            today()->getTimestamp() -
            $tanggal->copy()->startOfDay()->getTimestamp();

        return max(0, intdiv($selisih, 86400));
    }
}
