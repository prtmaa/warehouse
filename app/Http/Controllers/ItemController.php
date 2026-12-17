<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Services\Warehouse\Akses;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    public function index()
    {
        return view("item.index");
    }

    public function data()
    {
        $item = Item::orderBy("created_at", "desc")->get();

        return datatables()
            ->of($item)
            ->addIndexColumn()
            ->addColumn("aksi", function ($item) {
                return '
                <div class="btn-group">
                    <button type="button" onclick="editForm(`' .
                    route("item.update", $item->id) .
                    '`)" class="btn btn-sm btn-info btn-flat"><i class="fa fa-pen"></i></button>
                    <button type="button" onclick="deleteData(`' .
                    route("item.destroy", $item->id) .
                    '`)" class="btn btn-sm btn-danger btn-flat"><i class="fa fa-trash"></i></button>
                </div>
                ';
            })
            ->rawColumns(["aksi"])
            ->make(true);
    }

    public function store(Request $request)
    {
        Akses::pastikanBolehInput();

        $request->merge([
            "name" => preg_replace("/\s+/", " ", trim((string) $request->name)),
        ]);

        $request->validate(
            ["name" => "required|string|max:255|unique:items,name"],
            [
                "name.required" => "Nama item wajib diisi.",
                "name.unique" => "Nama item sudah ada.",
            ],
        );

        $item = new Item();
        $item->name = $request->name;
        $item->save();

        return response()->json("Data berhasil disimpan", 200);
    }
    public function show($id)
    {
        $item = Item::find($id);

        return response()->json($item);
    }

    public function update(Request $request, $id)
    {
        Akses::pastikanBolehInput();

        $item = Item::findOrFail($id);

        $request->merge([
            "name" => preg_replace("/\s+/", " ", trim((string) $request->name)),
        ]);

        $request->validate(
            [
                "name" =>
                    "required|string|max:255|unique:items,name," . $item->id,
            ],
            [
                "name.required" => "Nama item wajib diisi.",
                "name.unique" => "Nama item sudah ada.",
            ],
        );

        $item->name = $request->name;
        $item->update();

        return response()->json("Data berhasil diubah", 200);
    }

    public function destroy($id)
    {
        Akses::pastikanBolehInput();

        $item = Item::findOrFail($id);

        try {
            $item->delete();
        } catch (QueryException $e) {
            if ($e->getCode() === "23000") {
                return response()->json(
                    [
                        "message" =>
                            "Item tidak bisa dihapus karena sudah dipakai.",
                    ],
                    422,
                );
            }
            throw $e;
        }

        return response()->json("Data berhasil dihapus", 200);
    }
}
