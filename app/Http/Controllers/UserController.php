<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Warehouse\Akses;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Kelola user (hanya admin). User tidak dihapus karena riwayat gudang mencatat pelakunya,
 * jadi akun yang tidak dipakai lagi cukup dinonaktifkan.
 */
class UserController extends Controller
{
    private const PERAN = ["admin", "staff", "viewer"];

    public function index()
    {
        Akses::pastikanBolehKelolaUser();

        return view("user.index");
    }

    public function data()
    {
        Akses::pastikanBolehKelolaUser();

        $saya = auth()->id();

        return datatables()
            ->of(User::query())
            ->addIndexColumn()
            ->editColumn(
                "name",
                fn($u) => e($u->name) .
                    ((int) $u->id === (int) $saya ? ' <span class="badge badge-light border">Anda</span>' : ""),
            )
            ->addColumn("peran_label", function ($u) {
                $warna = ["admin" => "danger", "staff" => "primary", "viewer" => "secondary"][$u->role] ?? "light";

                return '<span class="badge badge-' . $warna . '">' . e(ucfirst((string) $u->role)) . "</span>";
            })
            ->addColumn(
                "status_label",
                fn($u) => $u->is_active
                    ? '<span class="badge badge-success">Aktif</span>'
                    : '<span class="badge badge-secondary">Nonaktif</span>',
            )
            ->addColumn(
                "login_terakhir",
                fn($u) => $u->last_login_at ? Carbon::parse($u->last_login_at)->format("d-m-Y H:i") : "-",
            )
            ->addColumn("aksi", function ($u) use ($saya) {
                $tombol =
                    '<button type="button" class="btn btn-sm btn-info btn-flat btn-edit" title="Ubah"' .
                    ' data-url="' . e(route("user.update", $u->id)) . '"' .
                    ' data-nama="' . e($u->name) . '"' .
                    ' data-email="' . e($u->email) . '"' .
                    ' data-peran="' . e($u->role) . '"' .
                    ' data-aktif="' . ($u->is_active ? 1 : 0) . '"' .
                    ' data-saya="' . ((int) $u->id === (int) $saya ? 1 : 0) . '"' .
                    '><i class="fa fa-pen"></i></button>';

                if ((int) $u->id !== (int) $saya) {
                    $tombol .= $u->is_active
                        ? ' <button type="button" class="btn btn-sm btn-warning btn-flat btn-aktif" title="Nonaktifkan"' .
                            ' data-url="' . e(route("user.aktif", $u->id)) . '" data-nama="' . e($u->name) . '"' .
                            ' data-aktif="1"><i class="fa fa-user-slash"></i></button>'
                        : ' <button type="button" class="btn btn-sm btn-success btn-flat btn-aktif" title="Aktifkan"' .
                            ' data-url="' . e(route("user.aktif", $u->id)) . '" data-nama="' . e($u->name) . '"' .
                            ' data-aktif="0"><i class="fa fa-user-check"></i></button>';
                }

                return $tombol;
            })
            ->rawColumns(["name", "peran_label", "status_label", "aksi"])
            ->make(true);
    }

    public function store(Request $request)
    {
        Akses::pastikanBolehKelolaUser();

        $data = $request->validate(
            [
                "name" => "required|string|max:255",
                "email" => "required|email|max:255|unique:users,email",
                "role" => ["required", Rule::in(self::PERAN)],
                "is_active" => "required|boolean",
                "password" => "required|string|min:8|confirmed",
            ],
            $this->pesan(),
        );

        $user = new User();
        $user->name = $this->rapi($data["name"]);
        $user->email = strtolower(trim($data["email"]));
        $user->role = $data["role"];
        $user->is_active = (bool) $data["is_active"];
        $user->password = Hash::make($data["password"]);
        $user->save();

        return response()->json("User berhasil ditambahkan", 200);
    }

    public function update(Request $request, User $user)
    {
        Akses::pastikanBolehKelolaUser();

        $data = $request->validate(
            [
                "name" => "required|string|max:255",
                "email" => ["required", "email", "max:255", Rule::unique("users", "email")->ignore($user->id)],
                "role" => ["required", Rule::in(self::PERAN)],
                "is_active" => "required|boolean",
                "password" => "nullable|string|min:8|confirmed",
            ],
            $this->pesan(),
        );

        $aktifBaru = (bool) $data["is_active"];

        $this->pastikanAman($user, $data["role"], $aktifBaru);

        $ganti = !empty($data["password"]);

        $user->name = $this->rapi($data["name"]);
        $user->email = strtolower(trim($data["email"]));
        $user->role = $data["role"];
        $user->is_active = $aktifBaru;

        if ($ganti) {
            $user->password = Hash::make($data["password"]);
        }

        $user->save();

        // password diganti atau akun dinonaktifkan: keluarkan sesi login user itu (bukan sesi sendiri)
        if (($ganti || !$aktifBaru) && (int) $user->id !== (int) auth()->id()) {
            $this->akhiriSesi($user);
        }

        return response()->json("User berhasil diubah", 200);
    }

    /** Aktifkan atau nonaktifkan cepat dari daftar. */
    public function aktif(User $user)
    {
        Akses::pastikanBolehKelolaUser();

        $aktifBaru = !$user->is_active;

        $this->pastikanAman($user, $user->role, $aktifBaru);

        $user->is_active = $aktifBaru;
        $user->save();

        if (!$aktifBaru) {
            $this->akhiriSesi($user);
        }

        return response()->json($aktifBaru ? "User diaktifkan" : "User dinonaktifkan", 200);
    }

    // ---------------------------------------------------------------

    /** Cegah admin mengunci dirinya sendiri atau menghapus admin aktif terakhir. */
    private function pastikanAman(User $user, string $peranBaru, bool $aktifBaru): void
    {
        if ((int) $user->id === (int) auth()->id()) {
            if ($peranBaru !== $user->role) {
                throw ValidationException::withMessages(["role" => "Anda tidak bisa mengubah peran akun sendiri."]);
            }

            if (!$aktifBaru) {
                throw ValidationException::withMessages(["is_active" => "Anda tidak bisa menonaktifkan akun sendiri."]);
            }
        }

        $adminAktifSekarang = $user->role === "admin" && $user->is_active;
        $adminAktifNanti = $peranBaru === "admin" && $aktifBaru;

        if ($adminAktifSekarang && !$adminAktifNanti) {
            $adaLain = User::where("role", "admin")
                ->where("is_active", true)
                ->where("id", "!=", $user->id)
                ->exists();

            if (!$adaLain) {
                throw ValidationException::withMessages([
                    "role" => "Harus ada minimal satu admin yang aktif.",
                ]);
            }
        }
    }

    /** Hapus sesi login user (hanya berlaku kalau sesi disimpan di database). */
    private function akhiriSesi(User $user): void
    {
        if (config("session.driver") === "database") {
            DB::table(config("session.table", "sessions"))->where("user_id", $user->id)->delete();
        }
    }

    private function rapi(string $teks): string
    {
        return preg_replace("/\s+/u", " ", trim($teks));
    }

    private function pesan(): array
    {
        return [
            "name.required" => "Nama wajib diisi.",
            "email.required" => "Email wajib diisi.",
            "email.email" => "Format email tidak valid.",
            "email.unique" => "Email sudah dipakai user lain.",
            "role.required" => "Peran wajib dipilih.",
            "role.in" => "Peran tidak valid.",
            "is_active.required" => "Status wajib dipilih.",
            "password.required" => "Password wajib diisi.",
            "password.min" => "Password minimal 8 karakter.",
            "password.confirmed" => "Konfirmasi password tidak sama.",
        ];
    }
}
