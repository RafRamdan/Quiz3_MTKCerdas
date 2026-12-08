<?php

declare(strict_types=1);

namespace App\Services\Integral;

use Brick\Math\BigRational;

/** Pemformat LaTeX untuk pecahan dan suku-suku aljabar. */
final class Tex
{
    public static function fr(BigRational $q): string
    {
        if ($q->getDenominator()->isEqualTo(1)) {
            return (string) $q->getNumerator();
        }
        $s = $q->isNegative() ? '-' : '';

        return $s . '\frac{' . $q->getNumerator()->abs() . '}{' . $q->getDenominator() . '}';
    }

    /** Seperti fr(), tetapi bilangan negatif diberi kurung. */
    public static function fp(BigRational $q): string
    {
        return $q->isNegative() ? '\left(' . self::fr($q) . '\right)' : self::fr($q);
    }

    /** Pecahan sebagai teks biasa: 3/2. */
    public static function fs(BigRational $q): string
    {
        return $q->getDenominator()->isEqualTo(1)
            ? (string) $q->getNumerator()
            : $q->getNumerator() . '/' . $q->getDenominator();
    }

    public static function coefBody(BigRational $c, string $body): string
    {
        if ($c->isEqualTo(1)) {
            return $body;
        }
        if ($c->isEqualTo(-1)) {
            return '-' . $body;
        }
        $num = $c->getNumerator();
        $den = $c->getDenominator();
        if ($den->isEqualTo(1)) {
            return $num . $body;
        }
        $sign = $c->isNegative() ? '-' : '';
        $p = $num->abs();
        if ($p->isEqualTo(1)) {
            return $sign . '\frac{' . $body . '}{' . $den . '}';
        }

        return $sign . '\frac{' . $p . '}{' . $den . '}' . $body;
    }

    /**
     * @param array<int, array{0: BigRational, 1: ?string}> $items [koefisien, body|null]; body null = konstanta
     */
    public static function addTerms(array $items): string
    {
        $out = '';
        foreach ($items as [$c, $body]) {
            if ($c->isZero()) {
                continue;
            }
            $abs = $c->abs();
            $t = $body === null ? self::fr($abs) : self::coefBody($abs, $body);
            if ($out === '') {
                $out = ($c->isNegative() ? '-' : '') . $t;
            } else {
                $out .= ($c->isNegative() ? ' - ' : ' + ') . $t;
            }
        }

        return $out === '' ? '0' : $out;
    }

    public static function pw(string $base, int $e): string
    {
        if ($e === 0) {
            return '1';
        }
        $inner = ($base === 'x' || $base === 'u') ? $base : '\left(' . $base . '\right)';

        return $e === 1 ? $inner : $inner . '^{' . $e . '}';
    }

    public static function mono(int $k): string
    {
        return $k === 1 ? 'x' : 'x^{' . $k . '}';
    }

    public static function lin(BigRational $a, BigRational $b): string
    {
        return self::addTerms([[$a, 'x'], [$b, null]]);
    }

    public static function quad(BigRational $a, BigRational $b): string
    {
        return self::addTerms([[$a, 'x^{2}'], [$b, null]]);
    }
}
