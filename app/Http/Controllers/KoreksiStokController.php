<?php

namespace App\Http\Controllers;

use App\Models\Serial;
use App\Models\SerialHistory;
use App\Services\Warehouse\Akses;
use App\Services\Warehouse\RiwayatTampil;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Halaman koreksi stok (mis. hasil stok opname): cari nomor seri, isi karung/CS/PID hasil hitung fisik.
 * Penyimpanan memakai endpoint koreksi.adjust yang sudah ada (KoreksiController::adjust),
 * jadi aturan dan pencatatan riwayat 'adjust' tetap satu pintu.
 * Hanya peran yang boleh koreksi (lihat Akses::PERAN_KOREKSI).
 */
class KoreksiStokController extends Controller
{
    public function index()
    {
        Akses::pastikanBolehKoreksi();

        return view("koreksi.index", [
            "daftarCs" => Serial::where("status", "in")->whereNotNull("cs")->distinct()->orderBy("cs")->limit(300)->pluck("cs"),
            "daftarPid" => Serial::where("status", "in")->whereNotNull("pid")->distinct()->orderBy("pid")->limit(300)->pluck("pid"),
        ]);
    }

    /** Saran nomor seri saat mengetik (yang ada di gudang, cocok dari awal). */
    public function saran(Request $request)
    {
        Akses::pastikanBolehKoreksi();

        $q = trim((string) $request->query("q", ""));

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $hasil = Serial::with("item:id,name")
            ->where("status", "in")
            ->where("serial_no", "like", addcslashes($q, "%_\\") . "%")
            ->orderBy("serial_no")
            ->limit(10)
            ->get();

        return response()->json(
            $hasil->map(
                fn($s) => [
                    "serial_no" => $s->serial_no,
                    "label" => "{$s->item->name} | CS {$s->cs} / PID {$s->pid} | {$s->karung} karung",
                ],
            ),
        );
    }

    /** Cari satu nomor seri persis, kembalikan kondisinya sekarang. */
    public function cari(Request $request)
    {
        Akses::pastikanBolehKoreksi();

        $no = trim((string) $request->query("q", ""));

        if ($no === "") {
            throw ValidationException::withMessages(["serial_no" => "Nomor seri wajib diisi."]);
        }

        $serial = Serial::with("item:id,name")->where("serial_no", $no)->first();

        if (!$serial) {
            throw ValidationException::withMessages(["serial_no" => "Nomor seri {$no} tidak ditemukan."]);
        }

        if ($serial->status !== "in") {
            throw ValidationException::withMessages([
                "serial_no" => "Nomor seri {$serial->serial_no} sedang OUT, tidak bisa dikoreksi.",
            ]);
        }

        return response()->json([
            "id" => $serial->id,
            "serial_no" => $serial->serial_no,
            "item" => $serial->item->name,
            "cs" => $serial->cs,
            "pid" => $serial->pid,
            "karung" => (int) $serial->karung,
            "url" => route("koreksi.adjust", $serial->id),
        ]);
    }

    /** DataTables riwayat koreksi (kejadian 'adjust'), terbaru di atas. */
    public function data(Request $request)
    {
        Akses::pastikanBolehKoreksi();

        $f = $request->validate([
            "dari" => "nullable|date",
            "sampai" => "nullable|date",
        ]);

        $q = (new SerialHistory())
            ->newQuery()
            ->from("serial_histories as h")
            ->join("serials as s", "s.id", "=", "h.serial_id")
            ->join("items as i", "i.id", "=", "s.item_id")
            ->leftJoin("users as u", "u.id", "=", "h.created_by")
            ->where("h.action", "adjust")
            ->select("h.*", "s.serial_no", "i.name as item_name", "u.name as oleh")
            ->selectRaw("EXISTS(SELECT 1 FROM serial_histories v WHERE v.reversal_of = h.id) as sudah_batal");

        if (!empty($f["dari"])) {
            $q->where("h.trx_date", ">=", $f["dari"]);
        }

        if (!empty($f["sampai"])) {
            $q->where("h.trx_date", "<=", $f["sampai"]);
        }

        return datatables()
            ->of($q)
            ->addIndexColumn()
            ->addColumn("waktu", fn($r) => $r->created_at ? $r->created_at->format("d-m-Y H:i") : "-")
            ->addColumn("tgl", fn($r) => $r->trx_date->format("d-m-Y"))
            ->addColumn(
                "serial_link",
                fn($r) => '<a href="' . e(route("riwayat.serial", $r->serial_id)) . '">' . e($r->serial_no) . "</a>",
            )
            ->addColumn(
                "sebelum",
                fn($r) => RiwayatTampil::lokasi($r->from_cs, $r->from_pid) .
                    '<br><small class="text-muted">' . (int) $r->karung_before . " karung</small>",
            )
            ->addColumn(
                "sesudah",
                fn($r) => RiwayatTampil::lokasi($r->to_cs, $r->to_pid) .
                    '<br><small class="text-muted">' . (int) $r->karung_after . " karung</small>",
            )
            ->addColumn("selisih", function ($r) {
                $d = (int) $r->karung_after - (int) $r->karung_before;

                if ($d === 0) {
                    return '<span class="text-muted">-</span>';
                }

                return $d > 0
                    ? '<span class="text-success font-weight-bold">+' . $d . "</span>"
                    : '<span class="text-danger font-weight-bold">' . $d . "</span>";
            })
            ->addColumn(
                "status_label",
                fn($r) => $r->sudah_batal
                    ? '<span class="badge badge-secondary">Dibatalkan</span>'
                    : '<span class="badge badge-success">Berlaku</span>',
            )
            ->setRowClass(fn($r) => $r->sudah_batal ? "text-muted" : "")
            ->rawColumns(["serial_link", "sebelum", "sesudah", "selisih", "status_label"])
            ->make(true);
    }
}
