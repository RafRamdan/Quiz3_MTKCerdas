<?php

declare(strict_types=1);

namespace App\Services\Integral;

use Brick\Math\BigRational;

/**
 * Polinom sebagai array [pangkat => koefisien BigRational].
 * Dipakai untuk menjabarkan hasil dan untuk verifikasi turunan.
 */
final class Poly
{
    /** @param array<int, BigRational> $p */
    public static function eval(array $p, BigRational $x): BigRational
    {
        $sum = BigRational::zero();
        foreach ($p as $k => $c) {
            $sum = $sum->plus($k === 0 ? $c : $c->multipliedBy($x->power($k)));
        }

        return $sum;
    }

    /** @param array<int, BigRational> $p @return array<int, BigRational> */
    public static function derivative(array $p): array
    {
        $d = [];
        foreach ($p as $k => $c) {
            if ($k >= 1) {
                $d[$k - 1] = $c->multipliedBy($k);
            }
        }

        return $d;
    }

    /** @param array<int, BigRational> $a @param array<int, BigRational> $b @return array<int, BigRational> */
    public static function mul(array $a, array $b): array
    {
        $r = [];
        foreach ($a as $i => $ca) {
            foreach ($b as $j => $cb) {
                $r[$i + $j] = ($r[$i + $j] ?? BigRational::zero())->plus($ca->multipliedBy($cb));
            }
        }

        return $r;
    }

    /** @param array<int, BigRational> $p @return array<int, BigRational> */
    public static function pow(array $p, int $e): array
    {
        $r = [0 => BigRational::one()];
        for ($i = 0; $i < $e; $i++) {
            $r = self::mul($r, $p);
        }

        return $r;
    }

    /** @param array<int, BigRational> $a @param array<int, BigRational> $b @return array<int, BigRational> */
    public static function add(array $a, array $b): array
    {
        foreach ($b as $k => $c) {
            $a[$k] = ($a[$k] ?? BigRational::zero())->plus($c);
        }

        return $a;
    }
}
