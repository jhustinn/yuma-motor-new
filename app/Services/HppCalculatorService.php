<?php

namespace App\Services;

class HppCalculatorService
{
    /**
     * Hitung HPP barang: harga_beli + ongkir + (harga_beli * risiko / 100)
     *
     * @return array{hpp: float, breakdown: array{harga_beli: float, ongkir: float, risiko_persen: float, risiko_amount: float}}
     */
    public function calculateItemHpp(float $hargaBeli, float $ongkir = 0, float $risiko = 0): array
    {
        $risikoAmount = $hargaBeli * $risiko / 100;
        $hpp = $hargaBeli + $ongkir + $risikoAmount;

        return [
            'hpp' => round($hpp, 2),
            'breakdown' => [
                'harga_beli' => $hargaBeli,
                'ongkir' => $ongkir,
                'risiko_persen' => $risiko,
                'risiko_amount' => round($risikoAmount, 2),
            ],
        ];
    }

    /**
     * Hitung HPP jasa per jam: total_biaya / jam_produktif
     *
     * @return array{hpp_per_jam: float, min_price: float, error?: string}
     */
    public function calculateServiceHpp(float $totalBiayaMekanik, float $jamProduktif): array
    {
        if ($jamProduktif <= 0) {
            return [
                'hpp_per_jam' => 0.0,
                'min_price' => 0.0,
                'error' => 'Jam produktif harus lebih dari 0',
            ];
        }

        $hppPerJam = $totalBiayaMekanik / $jamProduktif;

        return [
            'hpp_per_jam' => round($hppPerJam, 2),
            'min_price' => round($hppPerJam * 2, 2),
        ];
    }

    public function calculateMargin(float $sellingPrice, float $hpp): float
    {
        if ($hpp <= 0) {
            return 0.0;
        }

        return round((($sellingPrice - $hpp) / $hpp) * 100, 2);
    }
}
