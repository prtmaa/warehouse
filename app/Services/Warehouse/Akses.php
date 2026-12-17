<?php

namespace App\Services\Warehouse;

use App\Models\SerialHistory;
use Illuminate\Support\Carbon;

class Akses
{
    /** Peran yang boleh koreksi dan membatalkan. Ubah di sini kalau staff juga boleh. */
    public const PERAN_KOREKSI = ["master", "admin"];

    /** Peran yang boleh menginput dan mengubah data. Peran lain (mis. viewer) hanya melihat. */
    public const PERAN_INPUT = ["master", "admin", "staff"];

    /** Peran yang boleh mengelola user. */
    public const PERAN_KELOLA_USER = ["master"];

    public const PESAN_HAPUS_IN = "Anda hanya bisa menghapus nomor seri yang Anda input sendiri pada hari ini (admin dan master tanpa batas waktu).";

    public static function bolehKoreksi(): bool
    {
        return auth()->check() &&
            in_array(auth()->user()->role, self::PERAN_KOREKSI, true);
    }

    public static function pastikanBolehKoreksi(): void
    {
        abort_unless(
            self::bolehKoreksi(),
            403,
            "Hanya admin atau master yang boleh melakukan koreksi atau pembatalan.",
        );
    }

    public static function bolehKelolaUser(): bool
    {
        return auth()->check() &&
            in_array(auth()->user()->role, self::PERAN_KELOLA_USER, true);
    }

    public static function pastikanBolehKelolaUser(): void
    {
        abort_unless(
            self::bolehKelolaUser(),
            403,
            "Hanya master yang boleh mengelola user.",
        );
    }

    public static function bolehInput(): bool
    {
        return auth()->check() &&
            in_array(auth()->user()->role, self::PERAN_INPUT, true);
    }

    public static function pastikanBolehInput(): void
    {
        abort_unless(
            self::bolehInput(),
            403,
            "Peran Anda tidak boleh mengubah data.",
        );
    }

    /**
     * Hapus IN: admin tanpa batas waktu. Staff hanya untuk nomor seri yang ia input sendiri
     * dan pada hari yang sama. Data lama tanpa pencatat (created_by kosong) hanya untuk admin.
     */
    public static function bolehHapusIn(SerialHistory $riwayat): bool
    {
        if (!auth()->check()) {
            return false;
        }

        if (self::bolehKoreksi()) {
            return true;
        }

        if (!self::bolehInput()) {
            return false;
        }

        return $riwayat->created_by !== null &&
            (int) $riwayat->created_by === (int) auth()->id() &&
            Carbon::parse($riwayat->created_at)->isToday();
    }
}
