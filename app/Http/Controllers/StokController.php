<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Serial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Stok terkini: kondisi nomor seri SEKARANG (diambil dari tabel serials, yang selalu diperbarui
 * oleh IN, OUT, IN sisa, MOVE, dan koreksi). Dilihat per CS, per lokasi (CS + PID), atau per nomor seri.
 * Hanya membaca
 */
class StokController extends Controller
{
    public function index()
    {
        return view("stok.index", [
            "items" => Item::orderBy("name")->get(["id", "name"]),
        ]);
    }

    /** Angka ringkasan (mengikuti filter item). */
    public function ringkasan(Request $request)
    {
        $di = $this->dasar($request);

        return response()->json([
            "serial" => (clone $di)->count(),
            "karung" => (int) (clone $di)->sum("karung"),
            "cs" => (clone $di)->distinct()->count("cs"),
            "lokasi" => (clone $di)
                ->distinct()
                ->count(DB::raw("CONCAT(cs, '|', pid)")),
            "out" => Serial::where("status", "out")
                ->when(
                    $request->filled("item_id"),
                    fn($q) => $q->where(
                        "item_id",
                        (int) $request->input("item_id"),
                    ),
                )
                ->count(),
        ]);
    }

    /** DataTables: satu baris per CS. */
    public function perCs(Request $request)
    {
        $rows = $this->dasar($request)
            ->select("cs")
            ->selectRaw(
                "COUNT(*) as jumlah_serial, COUNT(DISTINCT pid) as jumlah_pid, SUM(karung) as total_karung",
            )
            ->groupBy("cs");

        return datatables()
            ->of($rows)
            ->addIndexColumn()
            ->addColumn(
                "aksi",
                fn(
                    $r,
                ) => '<button type="button" class="btn btn-sm btn-primary btn-flat btn-lihat" data-cs="' .
                    e($r->cs) .
                    '" data-pid=""><i class="fa fa-list"></i> Nomor seri</button>',
            )
            ->rawColumns(["aksi"])
            ->with([
                "total_karung" => (int) $this->dasar($request)->sum("karung"),
            ])
            ->make(true);
    }

    /** DataTables: satu baris per nomor seri, dengan filter. Status: in (bawaan) | out | semua. */
    public function perSerial(Request $request)
    {
        $like = fn($v) => "%" . addcslashes(trim((string) $v), "%_\\") . "%";

        $base = Serial::query()->join(
            "items as i",
            "i.id",
            "=",
            "serials.item_id",
        );

        $status = $request->input("status", "in");

        if (in_array($status, ["in", "out"], true)) {
            $base->where("serials.status", $status);
        }

        if ($request->filled("item_id")) {
            $base->where("serials.item_id", (int) $request->input("item_id"));
        }

        if ($request->filled("cs")) {
            $base->where("serials.cs", "like", $like($request->input("cs")));
        }

        if ($request->filled("serial_no")) {
            $base->where(
                "serials.serial_no",
                "like",
                $like($request->input("serial_no")),
            );
        }

        $totalKarung = (int) (clone $base)->sum("serials.karung");

        $rows = (clone $base)->select(
            "serials.id",
            "serials.serial_no",
            "serials.cs",
            "serials.pid",
            "serials.karung",
            "serials.status",
            "serials.updated_at",
            "i.name as item_name",
        );

        return datatables()
            ->of($rows)
            ->addIndexColumn()
            ->addColumn(
                "serial_link",
                fn($r) => '<a href="' .
                    e(route("riwayat.serial", $r->id)) .
                    '">' .
                    e($r->serial_no) .
                    "</a>",
            )
            ->addColumn(
                "status_label",
                fn($r) => $r->status === "in"
                    ? '<span class="badge badge-success">Di gudang</span>'
                    : '<span class="badge badge-danger">OUT</span>',
            )
            ->addColumn(
                "diperbarui",
                fn($r) => $r->updated_at
                    ? $r->updated_at->format("d-m-Y H:i")
                    : "-",
            )
            ->addColumn(
                "aksi",
                fn($r) => '<a href="' .
                    e(route("riwayat.serial", $r->id)) .
                    '" class="btn btn-sm btn-info btn-flat" title="Riwayat"><i class="fa fa-clock-rotate-left"></i></a>',
            )
            ->rawColumns(["serial_link", "status_label", "aksi"])
            ->with(["total_karung" => $totalKarung])
            ->make(true);
    }

    /** Nomor seri yang ada di gudang, opsional disaring per item. */
    private function dasar(Request $request)
    {
        return Serial::query()
            ->where("status", "in")
            ->whereNotNull("cs")
            ->when(
                $request->filled("item_id"),
                fn($q) => $q->where(
                    "item_id",
                    (int) $request->input("item_id"),
                ),
            );
    }
}
