<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            "AU 1,0 CHIO CHICKEN AEB PBL FZ",
            "AU 1,3 CHIO CHICKEN AEB PBL FZ",
            "AU 1,4 CHIO CHICKEN AEB PBL FZ",
            "AU 1,5 CHIO CHICKEN AEB PBL FZ",
            "BB IND 2000GR AEB PBL FZ",
            "BL WHOLE AEB PBL FZ",
            "BSB WHOLE AEB PBL FZ",
            "BSB WHOLE R FZ",
            "BSL WHOLE AEB PBL FZ",
            "CCM AEB SMG FZ",
            "CINCANG CAMPUR AEB PBL FZ",
            "KULIT 1KG AEB PBL FZ",
            "KULIT 3-10GR AEB PBL FZ",
            "KULIT AEB PBL FZ",
            "KULIT SPC AEB SMG FZ",
            "LEMAK AEB PBL FZ",
            "MDM N AEB SMG FZ",
            "SAYAP AEB PBL R FZ",
            "SAYAP NC L (100-120) AEB SMG FZ",
            "SAYAP NC M (80-100) AEB SMG FZ",
            "SAYAP NC S (60 - 80) AEB SMG FZ",
            "SAYAP NC XL (120-150) AEB SMG FZ",
            "SAYAP UTUH L (90 - 100) AEB SMG FZ",
            "SAYAP UTUH M (75 - 90) AEB SMG FZ",
            "SAYAP UTUH XL (UP 100 ) AEB PBL FZ",
            "TULANG DADA CIO FZ",
            "TULANG PAHA CIO FZ",
            "TUNGGIR AEB PBL FZ",
            "KK 0,8 IND FZ",
            "KK 0,9 A IND FZ",
            "KK 1,0 IND FZ",
            "KK 0,7 03 FZ",
            "KK 1,0 03 FZ",
            "KK 1,1 03 FZ",
            "KK 1,2 03 FZ",
            "BLD CHICKEN KATSU IND FZ",
            "BLD IND FZ",
            "BLD SLICE IND FZ",
            "BLP IND FZ",
            "BLPK IND FZ",
            "KULIT IND FZ",
            "SAYAP 2KG A IND FZ",
            "TRIMMING BLD IND FZ",
            "TRIMMING BLP IND FZ",
            "BLD CHICKEN STEAK IND FZ",
            "BLP SLICE 10GR IND FZ",
            "CU 90-110 IND MIX RJT FZ",
            "GEPREKIN P9 RJT FZ",
            "HISANA 10-11 P9 RJT FZ",
            "HISANA 11-12 P9 RJT FZ",
            "SAYAP B IND FZ",
            "Sampel Indofarm FZ",
            "WINGSTOP CHICKEN 1,2-1,3 WGS RJT FZ",
            "WINGSTOP CHICKEN WGS RJT FZ",
            "LEMAK IND FZ",
            "TUNGGIR IND FZ",
            "BLP WGS IND FZ",
            "Chicken Tender WGS IND FZ",
            "Geprekin P14 IND FZ",
            "Geprekin P9 IND FZ",
            "HISANA 10-11 P9 ORI RJT FZ",
            "HISANA 11-12 P9 ORI FZ",
            "HISANA 11-12 P9 ORI RJT FZ",
            "RC 07-08 FZ",
            "WINGS WGS IND RJT FZ",
            "WINGS WGS IND FZ",
            "WINGSTOP CHICKEN 1,2-1,3 IND FZ",
            "WINGSTOP CHICKEN 1,2-1,3 IND RJT FZ",
            "WINGSTOP CHICKEN IND FZ",
        ];

        $now = now();

        $rows = collect($names)
            ->map(fn($n) => trim(preg_replace("/\s+/", " ", $n))) // rapikan spasi ganda
            ->filter()
            ->unique()
            ->map(
                fn($n) => [
                    "name" => $n,
                    "created_at" => $now,
                    "updated_at" => $now,
                ],
            )
            ->values()
            ->all();

        // insertOrIgnore: nama yang sudah ada dilewati, data lama tidak disentuh
        $masuk = DB::table("items")->insertOrIgnore($rows);

        $this->command?->info(
            "Item baru ditambahkan: {$masuk} dari " . count($rows),
        );
    }
}
