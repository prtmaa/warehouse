<?php

namespace App\Services\Warehouse;

class Lokasi
{
    /**
     * Rapikan nilai CS / PID supaya "a-01", "A-01", dan " A-01 " dianggap satu lokasi yang sama:
     * buang spasi di tepi, spasi ganda jadi satu, huruf besar. Aman dipanggil berulang.
     */
    public static function rapikan(?string $nilai): string
    {
        $nilai = preg_replace('/\s+/u', ' ', trim((string) $nilai)) ?? '';

        return mb_strtoupper($nilai, 'UTF-8');
    }
}
