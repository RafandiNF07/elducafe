<?php

namespace App\Support;

/**
 * Utilitas uang berbasis sen integer.
 *
 * Harga pada basis data bertipe DECIMAL, tetapi seluruh perhitungan
 * dilakukan dalam sen (integer) agar tidak bergantung pada ekstensi
 * bcmath dan tidak memakai floating point.
 */
class Money
{
    /**
     * Ubah nilai desimal (string/angka) menjadi sen integer.
     *
     * Contoh: "15000.00" -> 1500000, "15000.5" -> 1500050, 15000 -> 1500000.
     * Digit ketiga pada pecahan dibulatkan setengah ke atas.
     */
    public static function toCents(string|int|float $amount): int
    {
        $string = trim((string) $amount);

        if ($string === '' || $string === '-' || $string === '.') {
            return 0;
        }

        $negative = false;

        if (str_starts_with($string, '-')) {
            $negative = true;
            $string = substr($string, 1);
        } elseif (str_starts_with($string, '+')) {
            $string = substr($string, 1);
        }

        // Format ribuan id-ID memakai titik pemisah ribuan dan koma desimal
        // hanya dipakai pada input tampilan; normalisasi ke titik desimal.
        if (str_contains($string, ',')) {
            $string = str_replace('.', '', $string);
            $string = str_replace(',', '.', $string);
        }

        [$whole, $fraction] = array_pad(explode('.', $string, 2), 2, '');

        $whole = $whole === '' ? '0' : $whole;
        $fraction = str_pad($fraction, 3, '0');

        $cents = ((int) $whole * 100) + (int) substr($fraction, 0, 2);

        if ((int) $fraction[2] >= 5) {
            $cents++;
        }

        return $negative ? -$cents : $cents;
    }

    /**
     * Ubah sen integer menjadi string desimal dua digit.
     *
     * Contoh: 1500000 -> "15000.00".
     */
    public static function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Kalikan harga desimal dengan jumlah integer (subtotal).
     */
    public static function mul(string|int|float $amount, int $quantity): string
    {
        return self::fromCents(self::toCents($amount) * $quantity);
    }

    /**
     * Jumlahkan dua nilai desimal.
     */
    public static function add(string|int|float $left, string|int|float $right): string
    {
        return self::fromCents(self::toCents($left) + self::toCents($right));
    }
}
