<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Pid;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\Warehouse\Akses;
use App\Services\Warehouse\HapusService;
use App\Services\Warehouse\InService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InController extends Controller
{
    public function __construct(
        private InService $service,
        private HapusService $hapus,
    ) {}

    /** Halaman awal: pilih tanggal + daftar tanggal IN yang pernah dibuat. */
    public function index()
    {
        return view("in.index");
    }

    /** DataTables daftar tanggal IN (yang belum dibatalkan). */
    public function data()
    {
        $in = Transaction::where("type", "in")
            ->whereNull("voided_at")
            ->withCount([
                "items" => function ($q) {
                    $q->whereNull("transaction_items.voided_at");
                },
            ])
            ->with("creator:id,name");

        $bolehInput = Akses::bolehInput();

        return datatables()
            ->of($in)
            ->addIndexColumn()
            ->editColumn("trx_date", function ($t) {
                return $t->trx_date->format("d-m-Y");
            })
            ->addColumn("oleh", function ($t) {
                return e($t->creator->name ?? "-");
            })
            ->addColumn("aksi", function ($t) use ($bolehInput) {
                $tombol =
                    '<a href="' .
                    route("in.show", $t->id) .
                    '" class="btn btn-sm btn-primary btn-flat"><i class="fa fa-folder-open"></i> Buka</a>';

                // tanggal kosong boleh dihapus (server tetap memeriksa lagi)
                if ($bolehInput && (int) $t->items_count === 0) {
                    $tombol .=
                        ' <button type="button" class="btn btn-sm btn-danger btn-flat btn-hapus-tanggal" data-url="' .
                        e(route("in.destroy", $t->id)) .
                        '" data-tanggal="' .
                        e($t->trx_date->format("d-m-Y")) .
                        '"><i class="fa fa-trash"></i></button>';
                }

                return $tombol;
            })
            ->rawColumns(["aksi"])
            ->make(true);
    }

    /** Buka (atau lanjutkan) tanggal, lalu masuk ke halaman input nomor seri. */
    public function openDate(Request $request)
    {
        Akses::pastikanBolehInput();

        $data = $request->validate(
            ["trx_date" => "required|date"],
            [
                "trx_date.required" => "Tanggal wajib diisi.",
                "trx_date.date" => "Format tanggal tidak valid.",
            ],
        );

        $in = $this->service->openDate($data["trx_date"]);

        return redirect()->route("in.show", $in->id);
    }

    /** Halaman input nomor seri untuk satu tanggal. */
    public function show(Transaction $transaction)
    {
        abort_unless(
            $transaction->type === "in" && !$transaction->voided_at,
            404,
        );

        $items = Item::orderBy("name")->get(["id", "name"]);
        $pallets = Pid::orderBy("pallet")->get(["id", "pallet"]);

        return view("in.show", [
            "in" => $transaction,
            "items" => $items,
            "pallets" => $pallets,
            "punyaIsi" => $transaction->items()->exists(),
        ]);
    }

    /** DataTables nomor seri (yang belum dibatalkan) pada satu tanggal IN. */
    public function serialData(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->type === "in", 404);

        $rows = TransactionItem::query()
            ->join("serials", "serials.id", "=", "transaction_items.serial_id")
            ->join("items", "items.id", "=", "serials.item_id")
            ->where("transaction_items.transaction_id", $transaction->id)
            ->whereNull("transaction_items.voided_at")
            ->select(
                "transaction_items.*",
                "serials.serial_no",
                "serials.kode_produksi",
                "items.name as item_name",
                DB::raw("(
                    SELECT u.name
                    FROM serial_histories h
                    JOIN users u ON u.id = h.created_by
                    WHERE h.serial_id = transaction_items.serial_id
                    AND h.transaction_id = transaction_items.transaction_id
                    AND h.action = 'in'
                    ORDER BY h.id DESC
                    LIMIT 1
                ) AS input_by"),
            )
            ->orderByDesc("transaction_items.id");

        // filter per item (kosong = semua item)
        $itemId = (int) $request->input("item_id");

        if ($itemId > 0) {
            $rows->where("serials.item_id", $itemId);
        }

        // pilihan filter: hanya item yang sudah diinput pada tanggal ini
        $daftarItem = TransactionItem::query()
            ->join("serials", "serials.id", "=", "transaction_items.serial_id")
            ->join("items", "items.id", "=", "serials.item_id")
            ->where("transaction_items.transaction_id", $transaction->id)
            ->whereNull("transaction_items.voided_at")
            ->select("items.id", "items.name")
            ->distinct()
            ->orderBy("items.name")
            ->get();

        // jumlah seluruh nomor seri tanggal ini (tidak terpengaruh filter)
        $totalSemua = TransactionItem::where("transaction_id", $transaction->id)
            ->whereNull("voided_at")
            ->count();

        return datatables()
            ->of($rows)
            ->addIndexColumn()
            ->editColumn("input_by", fn($r) => $r->input_by ?? "-")
            ->addColumn("aksi", function ($r) use ($transaction) {
                $r->setRelation("transaction", $transaction);

                $alasan = $this->hapus->alasanTidakBisa($r);

                if ($alasan !== null) {
                    return '<span class="text-muted" title="' .
                        e($alasan) .
                        '">-</span>';
                }

                $tombol = "";

                // CS masih kosong / "-" -> boleh diisi (server tetap memeriksa lagi)
                if ($this->hapus->csKosong($r->cs)) {
                    $tombol .=
                        '<button type="button" class="btn btn-sm btn-warning btn-flat btn-edit-cs" data-url="' .
                        e(route("in.ubahCs", [$transaction->id, $r->id])) .
                        '" data-serial="' .
                        e($r->serial_no) .
                        '"><i class="fa fa-pen"></i> CS</button> ';
                }

                // PID masih kosong / "-" -> boleh diisi (server tetap memeriksa lagi)
                if ($this->hapus->pidKosong($r->pid)) {
                    $tombol .=
                        '<button type="button" class="btn btn-sm btn-warning btn-flat btn-edit-pid" data-url="' .
                        e(route("in.ubahPid", [$transaction->id, $r->id])) .
                        '" data-serial="' .
                        e($r->serial_no) .
                        '"><i class="fa fa-pen"></i> PID</button> ';
                }

                $tombol .=
                    '<button type="button" class="btn btn-sm btn-danger btn-flat btn-hapus-in" data-url="' .
                    e(route("in.hapusSerial", [$transaction->id, $r->id])) .
                    '" data-serial="' .
                    e($r->serial_no) .
                    '"><i class="fa fa-trash"></i></button>';

                return $tombol;
            })
            ->rawColumns(["aksi"])
            ->with([
                "daftar_item" => $daftarItem,
                "total_semua" => $totalSemua,
            ])
            ->make(true);
    }

    /** Tambah satu nomor seri (pilih item -> langsung masuk IN). */
    public function addSerial(Request $request, Transaction $transaction)
    {
        Akses::pastikanBolehInput();
        abort_unless($transaction->type === "in", 404);

        // kode produksi otomatis kapital (kosong tetap null)
        $request->merge([
            "kode_produksi" => $request->filled("kode_produksi")
                ? strtoupper(trim($request->input("kode_produksi")))
                : null,
        ]);

        $data = $request->validate(
            [
                "item_id" => "required|exists:items,id",
                "serial_no" => "required|string|max:100",
                "kode_produksi" => "nullable|string|max:100",
                "cs" => "nullable|string|max:100",
                "pid" => "nullable|string|max:100",
                "karung" => "required|integer|min:1",
            ],
            [
                "item_id.required" => "Item wajib dipilih.",
                "item_id.exists" => "Item tidak ditemukan.",
                "serial_no.required" => "Nomor seri wajib diisi.",
                "kode_produksi.max" => "Kode produksi maksimal 100 karakter.",
                "karung.required" => "Jumlah karung wajib diisi.",
                "karung.integer" => "Jumlah karung harus berupa angka.",
                "karung.min" => "Jumlah karung minimal 1.",
            ],
        );

        $this->service->addSerial($transaction, $data);

        return response()->json("Nomor seri berhasil disimpan", 200);
    }

    /** Hapus satu nomor seri yang salah ketik (belum diproses). */
    public function hapusSerial(
        Transaction $transaction,
        TransactionItem $baris,
    ) {
        Akses::pastikanBolehInput();
        abort_unless(
            $transaction->type === "in" &&
                (int) $baris->transaction_id === (int) $transaction->id,
            404,
        );

        $this->hapus->hapusBarisIn($baris);

        return response()->json("Nomor seri berhasil dihapus", 200);
    }

    /** Isi CS yang masih kosong / "-" pada baris IN (belum diproses). */
    public function ubahCs(
        Request $request,
        Transaction $transaction,
        TransactionItem $baris,
    ) {
        Akses::pastikanBolehInput();
        abort_unless(
            $transaction->type === "in" &&
                (int) $baris->transaction_id === (int) $transaction->id,
            404,
        );

        $data = $request->validate(
            ["cs" => "required|string|in:1,2,5"],
            [
                "cs.required" => "CS wajib dipilih.",
                "cs.in" => "CS tidak valid.",
            ],
        );

        $this->hapus->ubahCsBarisIn($baris, $data["cs"]);

        return response()->json("CS berhasil diubah", 200);
    }

    /** Isi PID yang masih kosong / "-" pada baris IN (belum diproses). */
    public function ubahPid(
        Request $request,
        Transaction $transaction,
        TransactionItem $baris,
    ) {
        Akses::pastikanBolehInput();
        abort_unless(
            $transaction->type === "in" &&
                (int) $baris->transaction_id === (int) $transaction->id,
            404,
        );

        $data = $request->validate(
            ["pid" => "required|string|max:100"],
            [
                "pid.required" => "PID wajib diisi.",
                "pid.max" => "PID maksimal 100 karakter.",
            ],
        );

        $this->hapus->ubahPidBarisIn($baris, $data["pid"]);

        return response()->json("PID berhasil diubah", 200);
    }

    /** Ubah tanggal header (hanya selama masih kosong). */
    public function ubahTanggal(Request $request, Transaction $transaction)
    {
        Akses::pastikanBolehInput();
        abort_unless($transaction->type === "in", 404);

        $data = $request->validate(
            ["trx_date" => "required|date"],
            [
                "trx_date.required" => "Tanggal wajib diisi.",
                "trx_date.date" => "Format tanggal tidak valid.",
            ],
        );

        $this->service->ubahTanggal($transaction, $data["trx_date"]);

        return response()->json("Tanggal berhasil diubah", 200);
    }

    /** Hapus header tanggal yang masih kosong. */
    public function destroy(Transaction $transaction)
    {
        Akses::pastikanBolehInput();
        abort_unless($transaction->type === "in", 404);

        $this->service->hapusHeader($transaction);

        return response()->json("Tanggal berhasil dihapus", 200);
    }
}
