<?php

namespace App\Http\Controllers;

use App\Models\Tujuan;
use App\Services\Warehouse\Akses;
use Illuminate\Http\Request;

/** Master tujuan OUT. Dipilih lewat Select2 di form OUT (endpoint cari). */
class TujuanController extends Controller
{
    public function index()
    {
        return view("tujuan.index", ["bolehInput" => Akses::bolehInput()]);
    }

    public function data()
    {
        $tujuan = Tujuan::withCount("transactions")->latest("id");
        $bolehInput = Akses::bolehInput();

        return datatables()
            ->of($tujuan)
            ->addIndexColumn()
            ->addColumn("aksi", function ($t) use ($bolehInput) {
                if (!$bolehInput) {
                    return "-";
                }

                return '<div class="btn-group">' .
                    '<button type="button" class="btn btn-sm btn-info btn-flat btn-edit" data-url="' .
                    e(route("tujuan.update", $t->id)) .
                    '" data-nama="' .
                    e($t->name) .
                    '"><i class="fa fa-pen"></i></button>' .
                    '<button type="button" class="btn btn-sm btn-danger btn-flat btn-hapus" data-url="' .
                    e(route("tujuan.destroy", $t->id)) .
                    '" data-nama="' .
                    e($t->name) .
                    '"><i class="fa fa-trash"></i></button>' .
                    "</div>";
            })
            ->rawColumns(["aksi"])
            ->make(true);
    }

    /** Sumber data Select2 (pencarian dan halaman otomatis). */
    public function cari(Request $request)
    {
        $q = trim((string) $request->query("q", ""));

        $hasil = Tujuan::query()
            ->when(
                $q !== "",
                fn($w) => $w->where(
                    "name",
                    "like",
                    "%" . addcslashes($q, "%_\\") . "%",
                ),
            )
            ->orderBy("name")
            ->paginate(30);

        return response()->json([
            "results" => $hasil
                ->map(fn($t) => ["id" => $t->id, "text" => $t->name])
                ->values(),
            "pagination" => ["more" => $hasil->hasMorePages()],
        ]);
    }

    public function store(Request $request)
    {
        Akses::pastikanBolehInput();

        $data = $this->validasi($request);

        Tujuan::create(["name" => $data["name"]]);

        return response()->json("Data berhasil disimpan", 200);
    }

    public function update(Request $request, Tujuan $tujuan)
    {
        Akses::pastikanBolehInput();

        $data = $this->validasi($request, $tujuan->id);

        $tujuan->update(["name" => $data["name"]]);

        return response()->json("Data berhasil diubah", 200);
    }

    public function destroy(Tujuan $tujuan)
    {
        Akses::pastikanBolehInput();

        if ($tujuan->transactions()->exists()) {
            return response()->json(
                [
                    "message" =>
                        "Tujuan tidak bisa dihapus karena sudah dipakai di OUT.",
                ],
                422,
            );
        }

        $tujuan->delete();

        return response()->json("Data berhasil dihapus", 200);
    }

    private function validasi(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            "name" => preg_replace(
                "/\s+/u",
                " ",
                trim((string) $request->input("name")),
            ),
        ]);

        return $request->validate(
            [
                "name" => [
                    "required",
                    "string",
                    "max:255",
                    \Illuminate\Validation\Rule::unique(
                        "tujuan",
                        "name",
                    )->ignore($ignoreId),
                ],
            ],
            [
                "name.required" => "Nama tujuan wajib diisi.",
                "name.unique" => "Tujuan sudah ada.",
            ],
        );
    }
}
