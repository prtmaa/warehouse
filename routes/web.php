<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\InController;
use App\Http\Controllers\KoreksiStokController;
use App\Http\Controllers\MoveController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\OutController;
use App\Http\Controllers\SisaController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\RiwayatController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\TujuanController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AktivitasLogController;
use App\Http\Controllers\KoreksiController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\MoverController;
use App\Http\Controllers\PidController;

// Login
Route::get("/login", [AuthController::class, "showLogin"])->name("login");
Route::post("/login", [AuthController::class, "login"])
    ->middleware("throttle:10,1")
    ->name("login.process");

Route::middleware("auth")->group(function () {
    Route::post("/logout", [AuthController::class, "logout"])->name("logout");

    Route::get("/item/data", [ItemController::class, "data"])->name(
        "item.data",
    );
    Route::resource("/item", ItemController::class);

    Route::get("/pid/data", [PidController::class, "data"])->name("pid.data");
    Route::resource("/pid", PidController::class);

    Route::get("/mover/data", [MoverController::class, "data"])->name(
        "mover.data",
    );
    Route::resource("/mover", MoverController::class);

    Route::prefix("in")
        ->name("in.")
        ->group(function () {
            Route::get("/", [InController::class, "index"])->name("index");
            Route::get("/data", [InController::class, "data"])->name("data");
            Route::post("/", [InController::class, "openDate"])->name("open");

            Route::get("/{transaction}", [InController::class, "show"])->name(
                "show",
            );
            Route::get("/{transaction}/data", [
                InController::class,
                "serialData",
            ])->name("serialData");
            Route::post("/{transaction}/serial", [
                InController::class,
                "addSerial",
            ])->name("addSerial");
            Route::delete("/{transaction}/serial/{baris}", [
                InController::class,
                "hapusSerial",
            ])->name("hapusSerial");
            Route::post("/{transaction}/tanggal", [
                InController::class,
                "ubahTanggal",
            ])->name("ubahTanggal");
            Route::delete("/{transaction}", [
                InController::class,
                "destroy",
            ])->name("destroy");
            Route::put("/in/{transaction}/serial/{baris}/pid", [
                InController::class,
                "ubahPid",
            ])->name("ubahPid");
            Route::put("/in/{transaction}/serial/{baris}/cs", [
                InController::class,
                "ubahCs",
            ])->name("ubahCs");
        });

    Route::prefix("move")
        ->name("move.")
        ->group(function () {
            Route::get("/", [MoveController::class, "index"])->name("index");
            Route::get("/data", [MoveController::class, "data"])->name("data");
            Route::post("/", [MoveController::class, "store"])->name("store");

            // dokumen MOVE yang sudah dibuat (hanya dilihat)
            Route::get("/dokumen", [
                MoveController::class,
                "dokumenData",
            ])->name("dokumen");
            Route::get("/dokumen/{transaction}", [
                MoveController::class,
                "show",
            ])->name("show");
            Route::get("/dokumen/{transaction}/data", [
                MoveController::class,
                "dokumenRows",
            ])->name("rows");
        });

    Route::prefix("out")
        ->name("out.")
        ->group(function () {
            Route::get("/", [OutController::class, "index"])->name("index");
            Route::get("/data", [OutController::class, "data"])->name("data");
            Route::post("/", [OutController::class, "store"])->name("store");

            Route::get("/{transaction}", [OutController::class, "show"])->name(
                "show",
            );
            Route::get("/{transaction}/data", [
                OutController::class,
                "serialData",
            ])->name("serialData");
            Route::get("/{transaction}/cari", [
                OutController::class,
                "cari",
            ])->name("cari");
            Route::post("/{transaction}/serial", [
                OutController::class,
                "addSerial",
            ])->name("addSerial");
            Route::delete("/{transaction}/serial/{baris}", [
                OutController::class,
                "removeSerial",
            ])->name("removeSerial");
            Route::put("/{transaction}", [
                OutController::class,
                "update",
            ])->name("update");
            Route::post("/{transaction}/post", [
                OutController::class,
                "post",
            ])->name("post");
            Route::delete("/{transaction}", [
                OutController::class,
                "destroy",
            ])->name("destroy");
        });

    Route::prefix("sisa")
        ->name("sisa.")
        ->group(function () {
            Route::get("/", [SisaController::class, "index"])->name("index");
            Route::get("/data", [SisaController::class, "data"])->name("data");

            // per DO (OUT yang sudah diposting)
            Route::get("/do/{transaction}", [
                SisaController::class,
                "show",
            ])->name("show");
            Route::get("/do/{transaction}/data", [
                SisaController::class,
                "rows",
            ])->name("rows");
            Route::post("/do/{transaction}/tuntas-semua", [
                SisaController::class,
                "tuntasSemua",
            ])->name("tuntasSemua");

            Route::post("/{baris}", [SisaController::class, "store"])->name(
                "store",
            );
            Route::post("/{baris}/tuntas", [
                SisaController::class,
                "tuntas",
            ])->name("tuntas");
            Route::post("/{baris}/batal-tuntas", [
                SisaController::class,
                "batalTuntas",
            ])->name("batalTuntas");
        });

    Route::prefix("riwayat")
        ->name("riwayat.")
        ->group(function () {
            Route::get("/", [RiwayatController::class, "index"])->name("index");
            Route::get("/data", [RiwayatController::class, "data"])->name(
                "data",
            );
            Route::get("/serial/{serial}", [
                RiwayatController::class,
                "serial",
            ])->name("serial");
        });

    Route::prefix("/")
        ->name("/.")
        ->group(function () {
            Route::get("/", [StokController::class, "index"])->name("index");
            Route::get("/ringkasan", [
                StokController::class,
                "ringkasan",
            ])->name("ringkasan");
            Route::get("/cs", [StokController::class, "perCs"])->name("cs");
            Route::get("/serial", [StokController::class, "perSerial"])->name(
                "serial",
            );
        });

    Route::prefix("user")
        ->name("user.")
        ->group(function () {
            Route::get("/", [UserController::class, "index"])->name("index");
            Route::get("/data", [UserController::class, "data"])->name("data");
            Route::post("/", [UserController::class, "store"])->name("store");
            Route::put("/{user}", [UserController::class, "update"])->name(
                "update",
            );
            Route::post("/{user}/aktif", [
                UserController::class,
                "aktif",
            ])->name("aktif");
        });

    Route::prefix("tujuan")
        ->name("tujuan.")
        ->group(function () {
            Route::get("/", [TujuanController::class, "index"])->name("index");
            Route::get("/data", [TujuanController::class, "data"])->name(
                "data",
            );
            Route::get("/cari", [TujuanController::class, "cari"])->name(
                "cari",
            );
            Route::post("/", [TujuanController::class, "store"])->name("store");
            Route::put("/{tujuan}", [TujuanController::class, "update"])->name(
                "update",
            );
            Route::delete("/{tujuan}", [
                TujuanController::class,
                "destroy",
            ])->name("destroy");
        });

    Route::prefix("koreksi")
        ->name("koreksi.")
        ->group(function () {
            // halaman koreksi stok (opname)
            Route::get("/", [KoreksiStokController::class, "index"])->name(
                "index",
            );
            Route::get("/saran", [KoreksiStokController::class, "saran"])->name(
                "saran",
            );
            Route::get("/cari", [KoreksiStokController::class, "cari"])->name(
                "cari",
            );
            Route::get("/data", [KoreksiStokController::class, "data"])->name(
                "data",
            );

            Route::post("/baris/{baris}/void", [
                KoreksiController::class,
                "voidItem",
            ])->name("voidItem");
            Route::post("/transaksi/{transaction}/void", [
                KoreksiController::class,
                "voidTransaction",
            ])->name("voidTransaction");
            Route::post("/serial/{serial}/adjust", [
                KoreksiController::class,
                "adjust",
            ])->name("adjust");
        });

    Route::prefix("log")
        ->name("log.")
        ->group(function () {
            Route::get("/", [AktivitasLogController::class, "index"])->name(
                "index",
            );
            Route::get("/data", [AktivitasLogController::class, "data"])->name(
                "data",
            );
        });

    Route::prefix("export")
        ->name("export.")
        ->group(function () {
            Route::get("/in/cek", [ExportController::class, "cekIn"])->name(
                "in.cek",
            );
            Route::get("/in/{transaction}", [
                ExportController::class,
                "in",
            ])->name("in");
            Route::get("/out/{transaction}", [
                ExportController::class,
                "out",
            ])->name("out");
        });

    Route::get("/chat", [ChatController::class, "index"])->name("chat");
    Route::post("/chat", [ChatController::class, "send"])->middleware(
        "throttle:20,1",
    );
});
