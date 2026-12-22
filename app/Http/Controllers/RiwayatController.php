<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Serial;
use App\Models\SerialHistory;
use App\Models\User;
use App\Services\Warehouse\RiwayatTampil;
use Illuminate\Http\Request;

/**
 * Riwayat lengkap seluruh kejadian (IN, OUT, IN sisa, MOVE, koreksi, batal) dengan filter,
 * dan timeline per nomor seri. Hanya membaca, jadi semua peran yang login boleh melihat.
 */
class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        return view("riwayat.index", [
            "items" => Item::orderBy("name")->get(["id", "name"]),
            "users" => User::orderBy("name")->get(["id", "name"]),
            "daftarAksi" => RiwayatTampil::AKSI,
            "serialAwal" => trim((string) $request->query("serial", "")),
        ]);
    }

    /** DataTables. Urutan bawaan: kejadian terbaru (id terbesar) di atas. */
    public function data(Request $request)
    {
        $f = $request->validate([
            "dari" => "nullable|date",
            "sampai" => "nullable|date",
            "aksi" => "nullable|array",
            "aksi.*" => "in:in,out,return,move,adjust,void",
            "item_id" => "nullable|integer",
            "user_id" => "nullable|integer",
            "serial" => "nullable|string|max:100",
            "kode" => "nullable|string|max:100",
            "cs" => "nullable|string|max:100",
            "pid" => "nullable|string|max:100",
            "do_no" => "nullable|string|max:100",
            "berlaku" => "nullable|boolean",
        ]);

        $like = fn($v) => "%" . addcslashes(trim((string) $v), "%_\\") . "%";

        $q = SerialHistory::query()
            ->from("serial_histories as h")
            ->join("serials as s", "s.id", "=", "h.serial_id")
            ->join("items as i", "i.id", "=", "s.item_id")
            ->leftJoin("transactions as t", "t.id", "=", "h.transaction_id")
            ->leftJoin("transactions as p", "p.id", "=", "t.parent_id")
            ->leftJoin("users as u", "u.id", "=", "h.created_by")
            ->leftJoin("serial_histories as rv", "rv.id", "=", "h.reversal_of")
            ->select(
                "h.*",
                "s.serial_no",
                "s.kode_produksi",
                "i.name as item_name",
                "u.name as oleh",
            )
            ->selectRaw(
                "t.type as trx_type, t.trx_date as dok_date, t.do_no as dok_do, t.parent_id as dok_parent_id, " .
                    "p.do_no as parent_do, rv.action as asal_void, " .
                    "EXISTS(SELECT 1 FROM serial_histories v WHERE v.reversal_of = h.id) as sudah_batal",
            );

        if (!empty($f["dari"])) {
            $q->where("h.trx_date", ">=", $f["dari"]);
        }

        if (!empty($f["sampai"])) {
            $q->where("h.trx_date", "<=", $f["sampai"]);
        }

        if (!empty($f["aksi"])) {
            $q->whereIn("h.action", $f["aksi"]);
        }

        if (!empty($f["item_id"])) {
            $q->where("s.item_id", $f["item_id"]);
        }

        if (!empty($f["user_id"])) {
            $q->where("h.created_by", $f["user_id"]);
        }

        if (!empty($f["serial"])) {
            $q->where("s.serial_no", "like", $like($f["serial"]));
        }

        if (!empty($f["kode"])) {
            $q->where("s.kode_produksi", "like", $like($f["kode"]));
        }

        // CS atau PID dicocokkan ke lokasi asal maupun tujuan
        if (!empty($f["cs"])) {
            $q->where(function ($w) use ($f, $like) {
                $w->where("h.from_cs", "like", $like($f["cs"]))->orWhere(
                    "h.to_cs",
                    "like",
                    $like($f["cs"]),
                );
            });
        }

        if (!empty($f["pid"])) {
            $q->where(function ($w) use ($f, $like) {
                $w->where("h.from_pid", "like", $like($f["pid"]))->orWhere(
                    "h.to_pid",
                    "like",
                    $like($f["pid"]),
                );
            });
        }

        // nomor DO: OUT langsung, atau IN sisa lewat DO asalnya
        if (!empty($f["do_no"])) {
            $q->where(function ($w) use ($f, $like) {
                $w->where("t.do_no", "like", $like($f["do_no"]))->orWhere(
                    "p.do_no",
                    "like",
                    $like($f["do_no"]),
                );
            });
        }

        // hanya kejadian yang masih berlaku: tanpa baris batal dan tanpa yang sudah dibatalkan
        if (!empty($f["berlaku"])) {
            $q->where("h.action", "!=", "void")->whereRaw(
                "NOT EXISTS(SELECT 1 FROM serial_histories v WHERE v.reversal_of = h.id)",
            );
        }

        return datatables()
            ->of($q)
            ->addIndexColumn()
            ->addColumn(
                "waktu",
                fn($r) => $r->created_at
                    ? $r->created_at->format("d-m-Y H:i")
                    : "-",
            )
            ->addColumn("tgl", fn($r) => $r->trx_date->format("d-m-Y"))
            ->addColumn(
                "serial_link",
                fn($r) => '<a href="' .
                    e(route("riwayat.serial", $r->serial_id)) .
                    '">' .
                    e($r->serial_no) .
                    "</a>",
            )
            ->addColumn(
                "aksi_label",
                fn($r) => RiwayatTampil::badge(
                    $r->action,
                    $r->asal_void,
                    (bool) $r->sudah_batal,
                ),
            )
            ->addColumn(
                "dari",
                fn($r) => RiwayatTampil::lokasi($r->from_cs, $r->from_pid),
            )
            ->addColumn(
                "ke",
                fn($r) => RiwayatTampil::lokasi($r->to_cs, $r->to_pid),
            )
            ->addColumn(
                "karung_txt",
                fn($r) => RiwayatTampil::karung(
                    $r->karung_before,
                    $r->karung_after,
                ),
            )
            ->addColumn(
                "dokumen",
                fn($r) => RiwayatTampil::dokumen(
                    $r->trx_type,
                    $r->transaction_id,
                    $r->dok_parent_id,
                    $r->dok_do,
                    $r->parent_do,
                    $r->dok_date,
                ),
            )
            ->setRowClass(fn($r) => $r->sudah_batal ? "text-muted" : "")
            ->rawColumns([
                "serial_link",
                "aksi_label",
                "dari",
                "ke",
                "karung_txt",
                "dokumen",
            ])
            ->make(true);
    }

    /** Timeline satu nomor seri. Urutan mengikuti urutan kejadian (id), bukan tanggal. */
    public function serial(Request $request, Serial $serial)
    {
        $serial->load("item:id,name");

        $terbaru = $request->query("urut") === "terbaru";

        $riwayat = SerialHistory::where("serial_id", $serial->id)
            ->with([
                "user:id,name",
                "transaction:id,type,do_no,parent_id,trx_date",
                "transaction.parent:id,do_no",
                "reversalOf:id,action",
            ])
            ->orderBy("id", $terbaru ? "desc" : "asc")
            ->get();

        $dibatalkan = $riwayat
            ->whereNotNull("reversal_of")
            ->pluck("reversal_of")
            ->all();

        $baris = $riwayat->map(function ($h) use ($dibatalkan) {
            $t = $h->transaction;
            $sudahBatal = in_array($h->id, $dibatalkan, true);

            return [
                "waktu" => $h->created_at
                    ? $h->created_at->format("d-m-Y H:i")
                    : "-",
                "tanggal" => $h->trx_date->format("d-m-Y"),
                "aksi" => RiwayatTampil::badge(
                    $h->action,
                    $h->reversalOf->action ?? null,
                    $sudahBatal,
                ),
                "dari" => RiwayatTampil::lokasi($h->from_cs, $h->from_pid),
                "ke" => RiwayatTampil::lokasi($h->to_cs, $h->to_pid),
                "karung" => RiwayatTampil::karung(
                    $h->karung_before,
                    $h->karung_after,
                ),
                "dokumen" => RiwayatTampil::dokumen(
                    $t?->type,
                    $t?->id,
                    $t?->parent_id,
                    $t?->do_no,
                    $t?->parent?->do_no,
                    $t?->trx_date,
                ),
                "oleh" => $h->user->name ?? "-",
                "catatan" => $h->notes,
                "batal" => $sudahBatal,
            ];
        });

        return view("riwayat.serial", [
            "serial" => $serial,
            "baris" => $baris,
            "terbaru" => $terbaru,
        ]);
    }
}
