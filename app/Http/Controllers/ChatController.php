<?php

namespace App\Http\Controllers;

use App\Services\WarehouseChat;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index()
    {
        session()->forget("chat_history");
        return view("chat");
    }

    public function send(Request $request, WarehouseChat $chat)
    {
        $data = $request->validate([
            "message" => ["required", "string", "max:300"],
        ]);

        $history = session("chat_history", []);
        $reply = $chat->reply($data["message"], $history);

        $history[] = ["role" => "user", "text" => $data["message"]];
        $history[] = ["role" => "bot", "text" => mb_substr($reply, 0, 1000)];
        session(["chat_history" => array_slice($history, -10)]);

        return response()->json(["reply" => $reply]);
    }
}
