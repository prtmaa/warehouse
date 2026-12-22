<?php

namespace App\Http\Controllers;

use App\Models\Mover;
use Illuminate\Support\Facades\DB;
use App\Services\Warehouse\Aktivitas;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class MoverController extends Controller
{
    public function index()
    {
        return view("mover.index");
    }

    public function data()
    {
        $mover = Mover::orderBy("created_at", "desc")->get();

        return datatables()
            ->of($mover)
            ->addIndexColumn()
            ->addColumn("aksi", function ($mover) {
                return '
                <div class="btn-group">
                    <button type="button" onclick="editForm(`' .
                    route("mover.update", $mover->id) .
                    '`)" class="btn btn-sm btn-info btn-flat"><i class="fa fa-pen"></i></button>
                    <button type="button" onclick="deleteData(`' .
                    route("mover.destroy", $mover->id) .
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
            "nama" => preg_replace("/\s+/", " ", trim((string) $request->nama)),
        ]);

        $request->validate(
            ["nama" => "required|string|max:255|unique:mover,nama"],
            [
                "nama.required" => "Nama mover wajib diisi.",
                "nama.unique" => "Nama mover sudah ada.",
            ],
        );

        $mover = new mover();
        $mover->nama = $request->nama;
        $mover->save();

        return response()->json("Data berhasil disimpan", 200);
    }
    public function show($id)
    {
        $mover = Mover::find($id);

        return response()->json($mover);
    }

    public function update(Request $request, $id)
    {
        $mover = Mover::findOrFail($id);

        $request->merge([
            "nama" => preg_replace("/\s+/", " ", trim((string) $request->nama)),
        ]);

        $request->validate(
            [
                "nama" =>
                    "required|string|max:255|unique:mover,nama," . $mover->id,
            ],
            [
                "nama.required" => "Nama mover wajib diisi.",
                "nama.unique" => "Nama mover sudah ada.",
            ],
        );

        $namaLama = $mover->nama;
        $mover->nama = $request->nama;
        $mover->update();

        if ($namaLama !== $mover->nama) {
            Aktivitas::catat(
                "mover.ubah",
                "Ubah nama mover dari {$namaLama} menjadi {$mover->nama}",
                "mover",
                $mover->id,
                ["dari" => $namaLama, "ke" => $mover->nama],
            );
        }

        return response()->json("Data berhasil diubah", 200);
    }

    public function destroy($id)
    {
        $mover = Mover::findOrFail($id);

        try {
            DB::transaction(function () use ($mover) {
                $mover->delete();

                Aktivitas::catat(
                    "mover.hapus",
                    "Hapus mover {$mover->nama}",
                    "mover",
                    $mover->id,
                    ["nama" => $mover->nama],
                );
            });
        } catch (QueryException $e) {
            if ($e->getCode() === "23000") {
                return response()->json(
                    [
                        "message" =>
                            "mover tidak bisa dihapus karena sudah dipakai.",
                    ],
                    422,
                );
            }
            throw $e;
        }

        return response()->json("Data berhasil dihapus", 200);
    }
}
