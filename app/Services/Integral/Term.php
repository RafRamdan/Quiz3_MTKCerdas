<?php

declare(strict_types=1);

namespace App\Services\Integral;

use Brick\Math\BigRational;

/**
 * Satu suku:  coef * x^j * mult(x) * base(x)^e
 *
 * Kelas ini punya turunan simbolik sendiri (aturan hasil kali + aturan rantai)
 * sehingga hasil integral dapat diverifikasi TANPA memakai rumus integralnya.
 */
final class Term
{
    /**
     * @param array<int, BigRational>|null $base
     * @param array<int, BigRational>|null $mult
     */
    public function __construct(
        public readonly BigRational $coef,
        public readonly int $j = 0,
        public readonly ?array $base = null,
        public readonly int $e = 0,
        public readonly ?array $mult = null,
    ) {
    }

    public function eval(BigRational $x): BigRational
    {
        $v = $this->coef;
        if ($this->j > 0) {
            $v = $v->multipliedBy($x->power($this->j));
        }
        if ($this->mult !== null) {
            $v = $v->multipliedBy(Poly::eval($this->mult, $x));
        }
        if ($this->base !== null && $this->e !== 0) {
            $v = $v->multipliedBy(Poly::eval($this->base, $x)->power($this->e)); // base = 0 & e < 0 -> exception
        }

        return $v;
    }

    /** d/dx [ c x^j P^e ] = c j x^(j-1) P^e + c e x^j P' P^(e-1)  @return list<Term> */
    public function derivative(): array
    {
        $out = [];
        if ($this->j > 0) {
            $out[] = new Term($this->coef->multipliedBy($this->j), $this->j - 1, $this->base, $this->e);
        }
        if ($this->base !== null && $this->e !== 0) {
            $out[] = new Term(
                $this->coef->multipliedBy($this->e),
                $this->j,
                $this->base,
                $this->e - 1,
                Poly::derivative($this->base),
            );
        }

        return $out;
    }

    /** Bentuk polinom (hanya jika e >= 0).  @return array<int, BigRational> */
    public function expand(): array
    {
        $p = $this->base === null ? [0 => BigRational::one()] : Poly::pow($this->base, $this->e);
        $r = [];
        foreach ($p as $k => $c) {
            $r[$k + $this->j] = $c->multipliedBy($this->coef);
        }

        return $r;
    }
}
