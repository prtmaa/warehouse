<?php

namespace App\Http\Controllers;

use App\Models\AktivitasLog;
use App\Models\User;
use App\Services\Warehouse\Akses;
use App\Services\Warehouse\Aktivitas;
use Illuminate\Http\Request;

class AktivitasLogController extends Controller
{
    public function index()
    {
        Akses::pastikanBolehKoreksi();

        return view("log.index", [
            "aksi" => Aktivitas::AKSI,
            "users" => User::orderBy("name")->get(["id", "name"]),
        ]);
    }

    /** DataTables log aktivitas dengan filter tanggal, pelaku, dan aksi. */
    public function data(Request $request)
    {
        Akses::pastikanBolehKoreksi();

        $request->validate([
            "dari" => "nullable|date",
            "sampai" => "nullable|date",
            "user_id" => "nullable|integer",
            "aksi" => "nullable|string|max:50",
        ]);

        $rows = AktivitasLog::query()
            ->with("user:id,name")
            ->when($request->filled("dari"), function ($q) use ($request) {
                $q->whereDate("created_at", ">=", $request->input("dari"));
            })
            ->when($request->filled("sampai"), function ($q) use ($request) {
                $q->whereDate("created_at", "<=", $request->input("sampai"));
            })
            ->when($request->filled("user_id"), function ($q) use ($request) {
                $q->where("user_id", (int) $request->input("user_id"));
            })
            ->when($request->filled("aksi"), function ($q) use ($request) {
                $q->where("aksi", $request->input("aksi"));
            });

        return datatables()
            ->of($rows)
            ->addColumn("waktu", function ($l) {
                return $l->created_at->format("d-m-Y H:i:s");
            })
            ->addColumn("pelaku", function ($l) {
                return $l->user->name ?? "-";
            })
            ->addColumn("aksi_label", function ($l) {
                return Aktivitas::AKSI[$l->aksi] ?? $l->aksi;
            })
            ->addColumn("detail", function ($l) {
                $json = json_encode(
                    $l->data ?: new \stdClass(),
                    JSON_UNESCAPED_UNICODE,
                );

                return '<button type="button" class="btn btn-sm btn-info btn-flat btn-detail"' .
                    ' data-waktu="' .
                    e($l->created_at->format("d-m-Y H:i:s")) .
                    '"' .
                    ' data-pelaku="' .
                    e($l->user->name ?? "-") .
                    '"' .
                    ' data-aksi="' .
                    e(Aktivitas::AKSI[$l->aksi] ?? $l->aksi) .
                    '"' .
                    ' data-ringkasan="' .
                    e($l->ringkasan) .
                    '"' .
                    ' data-ip="' .
                    e($l->ip_address ?? "-") .
                    '"' .
                    ' data-detail="' .
                    e($json) .
                    '">' .
                    '<i class="fa fa-eye"></i></button>';
            })
            ->rawColumns(["detail"])
            ->make(true);
    }
}
