<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * B-7 Fix: Populate capital_lat / capital_lng for all 100 regions.
 * Without these coordinates the distance-badge Haversine check silently skips
 * every region (BadgeService::checkDistanceBadges returns collect() early).
 *
 * Sources: US state capitals (official), Canadian provincial capitals (official),
 * Mexican state capitals (official), US territories (Hagåtña / San Juan already set).
 * IDs 97 (Guam) and 98 (Puerto Rico) already had coordinates — skipped here.
 * ID 99 (US Federal) → Washington DC.
 * ID 100 (Canada National Defence) → Ottawa (federal capital).
 */
return new class extends Migration
{
    public function up(): void
    {
        $coordinates = [
            // ── US States (IDs 1–51) ──────────────────────────────────────
            1  => [32.3617,  -86.2792],  // Alabama       — Montgomery
            2  => [58.3005, -134.4197],  // Alaska        — Juneau
            3  => [33.4484, -112.0740],  // Arizona       — Phoenix
            4  => [34.7465,  -92.2896],  // Arkansas      — Little Rock
            5  => [38.5816, -121.4944],  // California    — Sacramento
            6  => [39.7392, -104.9903],  // Colorado      — Denver
            7  => [41.7637,  -72.6851],  // Connecticut   — Hartford
            8  => [39.1582,  -75.5244],  // Delaware      — Dover
            9  => [38.9072,  -77.0369],  // DC            — Washington
            10 => [30.4518,  -84.2807],  // Florida       — Tallahassee
            11 => [33.7490,  -84.3880],  // Georgia       — Atlanta
            12 => [21.3069, -157.8583],  // Hawaii        — Honolulu
            13 => [43.6150, -116.2023],  // Idaho         — Boise
            14 => [39.7817,  -89.6501],  // Illinois      — Springfield
            15 => [39.7684,  -86.1581],  // Indiana       — Indianapolis
            16 => [41.5868,  -93.6250],  // Iowa          — Des Moines
            17 => [39.0558,  -95.6890],  // Kansas        — Topeka
            18 => [38.2009,  -84.8733],  // Kentucky      — Frankfort
            19 => [30.4515,  -91.1871],  // Louisiana     — Baton Rouge
            20 => [44.3106,  -69.7795],  // Maine         — Augusta
            21 => [38.9784,  -76.4922],  // Maryland      — Annapolis
            22 => [42.3601,  -71.0589],  // Massachusetts — Boston
            23 => [42.7325,  -84.5555],  // Michigan      — Lansing
            24 => [44.9537,  -93.0900],  // Minnesota     — Saint Paul
            25 => [32.2988,  -90.1848],  // Mississippi   — Jackson
            26 => [38.5767,  -92.1735],  // Missouri      — Jefferson City
            27 => [46.5958, -112.0270],  // Montana       — Helena
            28 => [40.8136,  -96.7026],  // Nebraska      — Lincoln
            29 => [39.1638, -119.7674],  // Nevada        — Carson City
            30 => [43.2081,  -71.5376],  // New Hampshire — Concord
            31 => [40.2171,  -74.7429],  // New Jersey    — Trenton
            32 => [35.6870, -105.9378],  // New Mexico    — Santa Fe
            33 => [42.6526,  -73.7562],  // New York      — Albany
            34 => [35.7796,  -78.6382],  // North Carolina — Raleigh
            35 => [46.8083, -100.7837],  // North Dakota  — Bismarck
            36 => [39.9612,  -82.9988],  // Ohio          — Columbus
            37 => [35.4676,  -97.5164],  // Oklahoma      — Oklahoma City
            38 => [44.9429, -123.0351],  // Oregon        — Salem
            39 => [40.2732,  -76.8867],  // Pennsylvania  — Harrisburg
            40 => [41.8240,  -71.4128],  // Rhode Island  — Providence
            41 => [34.0007,  -81.0348],  // South Carolina — Columbia
            42 => [44.3683, -100.3510],  // South Dakota  — Pierre
            43 => [36.1627,  -86.7816],  // Tennessee     — Nashville
            44 => [30.2672,  -97.7431],  // Texas         — Austin
            45 => [40.7608, -111.8910],  // Utah          — Salt Lake City
            46 => [44.2601,  -72.5754],  // Vermont       — Montpelier
            47 => [37.5407,  -77.4360],  // Virginia      — Richmond
            48 => [47.0379, -122.9007],  // Washington    — Olympia
            49 => [38.3498,  -81.6326],  // West Virginia — Charleston
            50 => [43.0731,  -89.4012],  // Wisconsin     — Madison
            51 => [41.1400, -104.8197],  // Wyoming       — Cheyenne

            // ── Canadian Provinces / Territories (IDs 52–64) ─────────────
            52 => [53.5461, -113.4938],  // Alberta                — Edmonton
            53 => [48.4284, -123.3656],  // British Columbia       — Victoria
            54 => [49.8951,  -97.1384],  // Manitoba               — Winnipeg
            55 => [45.9636,  -66.6431],  // New Brunswick          — Fredericton
            56 => [47.5615,  -52.7126],  // Newfoundland & Labrador — St. John's
            57 => [62.4540, -114.3718],  // Northwest Territories  — Yellowknife
            58 => [44.6488,  -63.5752],  // Nova Scotia            — Halifax
            59 => [63.7467,  -68.5170],  // Nunavut                — Iqaluit
            60 => [43.6532,  -79.3832],  // Ontario                — Toronto
            61 => [46.2382,  -63.1311],  // Prince Edward Island   — Charlottetown
            62 => [46.8139,  -71.2080],  // Quebec                 — Quebec City
            63 => [50.4452, -104.6189],  // Saskatchewan           — Regina
            64 => [60.7212, -135.0568],  // Yukon                  — Whitehorse

            // ── Mexican States (IDs 65–96) ───────────────────────────────
            65 => [21.8818, -102.2916],  // Aguascalientes  — Aguascalientes
            66 => [32.6245, -115.4523],  // Baja California — Mexicali
            67 => [24.1426, -110.3128],  // Baja California Sur — La Paz
            68 => [19.8301,  -90.5349],  // Campeche        — Campeche
            69 => [16.7569,  -93.1292],  // Chiapas         — Tuxtla Gutiérrez
            70 => [28.6329, -106.0691],  // Chihuahua       — Chihuahua City
            71 => [19.4326,  -99.1332],  // Ciudad de México — Mexico City
            72 => [25.4232, -101.0032],  // Coahuila        — Saltillo
            73 => [19.2452, -103.7241],  // Colima          — Colima
            74 => [24.0277, -104.6532],  // Durango         — Durango City
            75 => [21.0190, -101.2574],  // Guanajuato      — Guanajuato City
            76 => [17.5506,  -99.5002],  // Guerrero        — Chilpancingo
            77 => [20.1011,  -98.7591],  // Hidalgo         — Pachuca
            78 => [20.6597, -103.3496],  // Jalisco         — Guadalajara
            79 => [19.2826,  -99.6557],  // México          — Toluca
            80 => [19.7060, -101.1951],  // Michoacán       — Morelia
            81 => [18.9242,  -99.2216],  // Morelos         — Cuernavaca
            82 => [21.5042, -104.8954],  // Nayarit         — Tepic
            83 => [25.6866, -100.3161],  // Nuevo León      — Monterrey
            84 => [17.0732,  -96.7266],  // Oaxaca          — Oaxaca City
            85 => [19.0414,  -98.2063],  // Puebla          — Puebla City
            86 => [20.5888, -100.3899],  // Querétaro       — Santiago de Querétaro
            87 => [18.5001,  -88.2963],  // Quintana Roo    — Chetumal
            88 => [22.1565, -100.9855],  // San Luis Potosí — San Luis Potosí City
            89 => [24.8091, -107.3940],  // Sinaloa         — Culiacán
            90 => [29.0729, -110.9559],  // Sonora          — Hermosillo
            91 => [17.9869,  -92.9303],  // Tabasco         — Villahermosa
            92 => [23.7369,  -99.1411],  // Tamaulipas      — Ciudad Victoria
            93 => [19.3182,  -98.1978],  // Tlaxcala        — Tlaxcala City
            94 => [19.5438,  -96.9102],  // Veracruz        — Xalapa (Jalapa)
            95 => [20.9674,  -89.5926],  // Yucatán         — Mérida
            96 => [22.7709, -102.5832],  // Zacatecas       — Zacatecas City

            // ── Special / Federal (IDs 97–100) ───────────────────────────
            // 97 Guam        — already set (Hagåtña 13.4792, 144.7500) — skipped
            // 98 Puerto Rico — already set (San Juan 18.4064, -66.0639) — skipped
            99  => [38.9072,  -77.0369],  // US Federal Govt  — Washington DC
            100 => [45.4215,  -75.6919],  // Canada Nat'l Defence — Ottawa
        ];

        foreach ($coordinates as $id => [$lat, $lng]) {
            DB::table('regions')->where('id', $id)->update([
                'capital_lat' => $lat,
                'capital_lng' => $lng,
            ]);
        }
    }

    public function down(): void
    {
        // Clear only the rows this migration set (leave 97/98 intact — they were pre-existing).
        $ids = array_keys(array_filter(
            range(1, 100),
            fn($id) => !in_array($id, [97, 98])
        ));
        // Rebuild as plain array
        $idsToNullify = array_values(array_filter(
            range(1, 100),
            fn($id) => !in_array($id, [97, 98])
        ));
        DB::table('regions')->whereIn('id', $idsToNullify)->update([
            'capital_lat' => null,
            'capital_lng' => null,
        ]);
    }
};
