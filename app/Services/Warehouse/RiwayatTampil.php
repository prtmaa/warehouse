<?php

namespace App\Services\Warehouse;

use Illuminate\Support\Carbon;

/** Bahan tampilan riwayat (label, lokasi, dokumen) yang dipakai halaman daftar dan halaman timeline. */
class RiwayatTampil
{
    /** Nilai kolom action => label di layar. */
    public const AKSI = [
        'in'     => 'IN',
        'out'    => 'OUT',
        'return' => 'IN sisa',
        'move'   => 'MOVE',
        'adjust' => 'Koreksi',
        'void'   => 'Batal',
    ];

    private const WARNA = [
        'in'     => 'success',
        'out'    => 'danger',
        'return' => 'info',
        'move'   => 'primary',
        'adjust' => 'warning',
        'void'   => 'secondary',
    ];

    /**
     * @param string|null $asal       khusus 'void': aksi dari kejadian yang dibatalkan
     * @param bool        $sudahBatal kejadian ini kemudian dibatalkan oleh baris void
     */
    public static function badge(string $action, ?string $asal = null, bool $sudahBatal = false): string
    {
        $label = self::AKSI[$action] ?? $action;

        if ($action === 'void' && $asal) {
            $label = 'Batal ' . (self::AKSI[$asal] ?? $asal);
        }

        $html = '<span class="badge badge-' . (self::WARNA[$action] ?? 'light') . '">' . e($label) . '</span>';

        if ($sudahBatal) {
            $html .= '<br><small class="text-muted">dibatalkan</small>';
        }

        return $html;
    }

    public static function lokasi(?string $cs, ?string $pid): string
    {
        if ($cs === null && $pid === null) {
            return '<span class="text-muted">-</span>';
        }

        return e(($cs ?? '-') . ' / ' . ($pid ?? '-'));
    }

    public static function karung($sebelum, $sesudah): string
    {
        return (int) $sebelum . ' &rarr; ' . (int) $sesudah;
    }

    /** Dokumen asal kejadian, berupa tautan ke halamannya kalau ada. */
    public static function dokumen(
        ?string $tipe,
        $id,
        $parentId,
        ?string $doNo,
        ?string $parentDo,
        $tanggal = null
    ): string {
        $rapi = fn (?string $do) => e(preg_replace('/~batal\d+$/', '', (string) $do));

        switch ($tipe) {
            case 'in':
                $tgl = $tanggal ? Carbon::parse($tanggal)->format('d-m-Y') : '';

                return '<a href="' . e(route('in.show', $id)) . '">IN ' . e($tgl) . '</a>';

            case 'out':
                return '<a href="' . e(route('out.show', $id)) . '">DO ' . $rapi($doNo) . '</a>';

            case 'return':
                return $parentId
                    ? '<a href="' . e(route('sisa.show', $parentId)) . '">IN sisa DO ' . $rapi($parentDo) . '</a>'
                    : 'IN sisa';

            case 'move':
                return '<a href="' . e(route('move.show', $id)) . '">MOVE #' . (int) $id . '</a>';

            default:
                return '<span class="text-muted">-</span>';
        }
    }
}
