<?php

namespace App\Support;

/** Hitungan Rupiah bulat (tanpa float untuk uang). Persen dinyatakan dalam basis poin. */
class Money
{
    /** "10.00" -> 1000. */
    public static function basisPoints(string|float|int $percent): int
    {
        return (int) round(((float) $percent) * 100);
    }

    /** Pembulatan setengah ke atas. */
    public static function percentOf(int $amount, int $basisPoints): int
    {
        return intdiv($amount * $basisPoints + 5000, 10000);
    }

    /** Bagian pajak di dalam harga yang sudah termasuk pajak. */
    public static function taxInside(int $amount, int $basisPoints): int
    {
        return intdiv($amount * $basisPoints + intdiv(10000 + $basisPoints, 2), 10000 + $basisPoints);
    }

    /**
     * Bagi $total secara proporsional terhadap $weights; jumlah hasil selalu tepat $total
     * (sisa pembulatan masuk ke baris terakhir).
     *
     * @param  list<int>  $weights
     * @return list<int>
     */
    public static function allocate(int $total, array $weights): array
    {
        $sum = array_sum($weights);

        if ($weights === [] || $sum === 0) {
            return array_fill(0, count($weights), 0);
        }

        $shares = array_map(fn (int $weight) => intdiv($total * $weight, $sum), $weights);
        $shares[count($shares) - 1] += $total - array_sum($shares);

        return $shares;
    }
}
