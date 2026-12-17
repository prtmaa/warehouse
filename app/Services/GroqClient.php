<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class GroqClient
{
    /** Satu giliran percakapan. Mengembalikan pesan assistant (content dan/atau tool_calls). */
    public function chat(array $messages, array $tools = []): array
    {
        $models = array_values(
            array_unique(
                array_filter([
                    config("services.groq.model"),
                    config("services.groq.fallback_model"),
                ]),
            ),
        );

        $last = null;

        foreach ($models as $model) {
            try {
                $payload = [
                    "model" => $model,
                    "messages" => $messages,
                    "temperature" => 0.2,
                    "reasoning_effort" => config(
                        "services.groq.effort",
                        "medium",
                    ),
                ];
                if ($tools) {
                    $payload["tools"] = $tools;
                    $payload["tool_choice"] = "auto";
                }

                $res = Http::withToken(config("services.groq.key"))
                    ->timeout(30)
                    ->retry(
                        2,
                        800,
                        function ($e) {
                            if ($e instanceof ConnectionException) {
                                return true;
                            }
                            return $e instanceof RequestException &&
                                in_array($e->response->status(), [
                                    429,
                                    500,
                                    502,
                                    503,
                                    504,
                                ]);
                        },
                        throw: false,
                    )
                    ->post(
                        "https://api.groq.com/openai/v1/chat/completions",
                        $payload,
                    )
                    ->throw();

                $msg = $res->json("choices.0.message");
                if (is_array($msg)) {
                    return $msg;
                }
            } catch (\Throwable $e) {
                $last = $e;
                report($e);
            }
        }

        throw $last ??
            new \RuntimeException("Groq tidak mengembalikan jawaban.");
    }

    /** Pemanggilan sederhana tanpa tool (dipakai SerialTracker). */
    public function generate(string $prompt, ?string $system = null): string
    {
        $messages = [];
        if ($system) {
            $messages[] = ["role" => "system", "content" => $system];
        }
        $messages[] = ["role" => "user", "content" => $prompt];

        $text = trim($this->chat($messages)["content"] ?? "");
        if ($text === "") {
            throw new \RuntimeException("Groq mengembalikan jawaban kosong.");
        }

        return $text;
    }
}
