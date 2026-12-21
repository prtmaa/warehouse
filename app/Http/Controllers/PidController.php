<?php

namespace App\Http\Controllers;

use App\Models\Pid;
use Illuminate\Support\Facades\DB;
use App\Services\Warehouse\Aktivitas;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class PidController extends Controller
{
    public function index()
    {
        return view("pid.index");
    }

    public function data()
    {
        $pid = Pid::orderBy("created_at", "desc")->get();

        return datatables()
            ->of($pid)
            ->addIndexColumn()
            ->addColumn("aksi", function ($pid) {
                return '
                <div class="btn-group">
                    <button type="button" onclick="editForm(`' .
                    route("pid.update", $pid->id) .
                    '`)" class="btn btn-sm btn-info btn-flat"><i class="fa fa-pen"></i></button>
                    <button type="button" onclick="deleteData(`' .
                    route("pid.destroy", $pid->id) .
                    '`)" class="btn btn-sm btn-danger btn-flat"><i class="fa fa-trash"></i></button>
                </div>
                ';
            })
            ->rawColumns(["aksi"])
            ->make(true);
    }

    public function store(Request $request)
    {
        $request->merge([
            "pallet" => preg_replace(
                "/\s+/",
                " ",
                trim((string) $request->pallet),
            ),
        ]);

        $request->validate(
            ["pallet" => "required|string|max:255|unique:pid,pallet"],
            [
                "pallet.required" => "Nama pid wajib diisi.",
                "pallet.unique" => "Nama pid sudah ada.",
            ],
        );

        $pid = new Pid();
        $pid->pallet = $request->pallet;
        $pid->save();

        return response()->json("Data berhasil disimpan", 200);
    }
    public function show($id)
    {
        $pid = Pid::find($id);

        return response()->json($pid);
    }

    public function update(Request $request, $id)
    {
        $pid = Pid::findOrFail($id);

        $request->merge([
            "pallet" => preg_replace(
                "/\s+/",
                " ",
                trim((string) $request->pallet),
            ),
        ]);

        $request->validate(
            [
                "pallet" =>
                    "required|string|max:255|unique:pid,pallet," . $pid->id,
            ],
            [
                "pallet.required" => "Nama pid wajib diisi.",
                "pallet.unique" => "Nama pid sudah ada.",
            ],
        );

        $namaLama = $pid->pallet;
        $pid->pallet = $request->pallet;
        $pid->update();

        if ($namaLama !== $pid->pallet) {
            Aktivitas::catat(
                "pid.ubah",
                "Ubah nama pid dari {$namaLama} menjadi {$pid->pallet}",
                "pid",
                $pid->id,
                ["dari" => $namaLama, "ke" => $pid->pallet],
            );
        }

        return response()->json("Data berhasil diubah", 200);
    }

    public function destroy($id)
    {
        $pid = Pid::findOrFail($id);

        try {
            DB::transaction(function () use ($pid) {
                $pid->delete();

                Aktivitas::catat(
                    "pid.hapus",
                    "Hapus PID {$pid->pallet}",
                    "pid",
                    $pid->id,
                    ["nama" => $pid->pallet],
                );
            });
        } catch (QueryException $e) {
            if ($e->getCode() === "23000") {
                return response()->json(
                    [
                        "message" =>
                            "PID tidak bisa dihapus karena sudah dipakai.",
                    ],
                    422,
                );
            }
            throw $e;
        }

        return response()->json("Data berhasil dihapus", 200);
    }
}
