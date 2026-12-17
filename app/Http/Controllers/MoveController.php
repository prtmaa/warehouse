<?php

namespace App\Http\Controllers;

use App\Models\Serial;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\Warehouse\Akses;
use App\Services\Warehouse\MoveService;
use App\Services\Warehouse\RiwayatTampil;
use Illuminate\Http\Request;

class MoveController extends Controller
{
    public function __construct(private MoveService $service) {}

    public function index()
    {
        // saran CS/PID yang sudah ada, supaya memilih daripada mengetik ulang
        $daftarCs = Serial::where("status", "in")->whereNotNull("cs")
            ->distinct()->orderBy("cs")->limit(300)->pluck("cs");

        $daftarPid = Serial::where("status", "in")->whereNotNull("pid")
            ->distinct()->orderBy("pid")->limit(300)->pluck("pid");

        return view("move.index", [
            "daftarCs" => $daftarCs,
            "daftarPid" => $daftarPid,
        ]);
    }

    /** DataTables nomor seri yang sedang di gudang. */
    public function data()
    {
        $rows = Serial::query()
            ->join("items", "items.id", "=", "serials.item_id")
            ->where("serials.status", "in")
            ->select(
                "serials.id",
                "serials.serial_no",
                "serials.cs",
                "serials.pid",
                "serials.karung",
                "items.name as item_name",
            )
            ->orderByDesc("serials.updated_at");

        return datatables()->of($rows)->make(true);
    }

    public function store(Request $request)
    {
        Akses::pastikanBolehInput();

        $data = $request->validate(
            [
                "cs" => "required|string|max:100",
                "pid" => "required|string|max:100",
                "serial_ids" => "required|array|min:1|max:500",
                "serial_ids.*" => "integer|distinct",
            ],
            [
                "cs.required" => "CS tujuan wajib diisi.",
                "pid.required" => "PID tujuan wajib diisi.",
                "serial_ids.required" => "Pilih minimal satu nomor seri.",
                "serial_ids.max" => "Maksimal 500 nomor seri per pemindahan.",
            ],
        );

        $hasil = $this->service->pindahkan(
            $data["serial_ids"],
            $data["cs"],
            $data["pid"],
            now()->toDateString(), // tanggal otomatis hari ini (zona waktu aplikasi)
        );

        return response()->json([
            "pesan" => $hasil["dipindah"] . " nomor seri dipindahkan",
            "dilewati" => $hasil["dilewati"],
        ]);
    }

    /** DataTables daftar dokumen MOVE (hanya dilihat). */
    public function dokumenData()
    {
        $aktif = function ($q) {
            $q->whereNull("transaction_items.voided_at");
        };

        $dok = Transaction::where("type", "move")
            ->withCount(["items as items_count" => $aktif])
            ->withMin(["items as cs_tujuan" => $aktif], "cs")
            ->withMin(["items as pid_tujuan" => $aktif], "pid")
            ->with("creator:id,name");

        return datatables()
            ->of($dok)
            ->addIndexColumn()
            ->addColumn("tgl", fn($t) => $t->trx_date->format("d-m-Y"))
            ->addColumn("waktu", fn($t) => $t->created_at ? $t->created_at->format("d-m-Y H:i") : "-")
            ->addColumn("oleh", fn($t) => $t->creator->name ?? "-")
            ->addColumn(
                "aksi",
                fn($t) => '<a href="' .
                    e(route("move.show", $t->id)) .
                    '" class="btn btn-sm btn-primary btn-flat"><i class="fa fa-folder-open"></i> Lihat</a>',
            )
            ->setRowClass(fn($t) => $t->voided_at ? "text-muted" : "")
            ->rawColumns(["aksi"])
            ->make(true);
    }

    /** Halaman satu dokumen MOVE (hanya dilihat). */
    public function show(Transaction $transaction)
    {
        abort_unless($transaction->type === "move", 404);

        $transaction->load("creator:id,name");

        return view("move.show", [
            "move" => $transaction,
            "jumlah" => $transaction->items()->whereNull("voided_at")->count(),
        ]);
    }

    /** Nomor seri dalam satu dokumen MOVE: lokasi asal (dari riwayat) dan lokasi tujuan. */
    public function dokumenRows(Transaction $transaction)
    {
        abort_unless($transaction->type === "move", 404);

        $rows = TransactionItem::query()
            ->join("serials as s", "s.id", "=", "transaction_items.serial_id")
            ->join("items as i", "i.id", "=", "s.item_id")
            ->leftJoin("serial_histories as h", function ($j) {
                $j->on("h.transaction_id", "=", "transaction_items.transaction_id")
                    ->on("h.serial_id", "=", "transaction_items.serial_id")
                    ->where("h.action", "=", "move");
            })
            ->where("transaction_items.transaction_id", $transaction->id)
            ->select(
                "transaction_items.id",
                "transaction_items.serial_id",
                "transaction_items.cs",
                "transaction_items.pid",
                "transaction_items.karung",
                "transaction_items.voided_at",
                "s.serial_no",
                "i.name as item_name",
                "h.from_cs",
                "h.from_pid",
            )
            ->orderBy("transaction_items.id");

        return datatables()
            ->of($rows)
            ->addIndexColumn()
            ->addColumn(
                "serial_link",
                fn($r) => '<a href="' . e(route("riwayat.serial", $r->serial_id)) . '">' . e($r->serial_no) . "</a>",
            )
            ->addColumn("dari", fn($r) => RiwayatTampil::lokasi($r->from_cs, $r->from_pid))
            ->addColumn("ke", fn($r) => RiwayatTampil::lokasi($r->cs, $r->pid))
            ->addColumn(
                "status_label",
                fn($r) => $r->voided_at
                    ? '<span class="badge badge-secondary">Dibatalkan</span>'
                    : '<span class="badge badge-success">Berlaku</span>',
            )
            ->setRowClass(fn($r) => $r->voided_at ? "text-muted" : "")
            ->rawColumns(["serial_link", "dari", "ke", "status_label"])
            ->make(true);
    }
}
