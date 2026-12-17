<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        // sudah login -> langsung ke halaman IN
        if (Auth::check()) {
            return redirect()->route("stok.index");
        }

        return view("auth.login");
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(
            [
                "email" => "required|email",
                "password" => "required",
            ],
            [
                "email.required" => "Email wajib diisi.",
                "email.email" => "Format email tidak valid.",
                "password.required" => "Password wajib diisi.",
            ],
        );

        // hanya akun aktif yang bisa masuk
        $credentials["is_active"] = true;

        if (!Auth::attempt($credentials, $request->boolean("remember"))) {
            return back()
                ->withErrors([
                    "email" =>
                        "Email atau password salah, atau akun tidak aktif.",
                ])
                ->onlyInput("email");
        }

        $request->session()->regenerate();

        Auth::user()
            ->forceFill(["last_login_at" => now()])
            ->save();

        return redirect()->intended(route("/.index"));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route("login");
    }
}
