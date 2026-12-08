<?php

declare(strict_types=1);

namespace App\Services\Integral;

use Brick\Math\BigRational as R;
use Brick\Math\Exception\MathException;

/**
 * Mesin perhitungan Kasus E: Integral Dasar dan Teknik Integrasi.
 *
 * - Semua hitungan memakai BigRational (pecahan eksak, tanpa pembulatan).
 * - Verifikasi memakai turunan simbolik (kelas Term), independen dari rumus integral.
 * - Input pengguna hanya di-parse sebagai angka; tidak pernah dieksekusi.
 */
final class IntegralEngine
{
    public const MAX_ABS_N = 20;

    public const KINDS = ['dasar', 'subst1', 'subst2', 'parsial'];

    // ------------------------------------------------------------------ entri
    /**
     * @param array<string, mixed> $in kind, a, b, n, c0..c5, lo, hi (semua string)
     * @return array{ok: bool, result: ?array, error: ?string, errorType: ?string}
     */
    public static function run(array $in): array
    {
        try {
            $kind = (string) ($in['kind'] ?? 'dasar');
            if (!in_array($kind, self::KINDS, true)) {
                throw new InputError('Jenis integral tidak dikenal.');
            }
            $loT = trim((string) ($in['lo'] ?? ''));
            $hiT = trim((string) ($in['hi'] ?? ''));
            if (($loT === '') !== ($hiT === '')) {
                throw new InputError('Isi kedua batas (bawah dan atas), atau kosongkan keduanya.');
            }
            $lo = $loT === '' ? null : self::parseNumber($loT, 'Batas bawah');
            $hi = $hiT === '' ? null : self::parseNumber($hiT, 'Batas atas');

            if ($kind === 'dasar') {
                $coeffs = [];
                for ($k = 0; $k <= 5; $k++) {
                    $coeffs[$k] = self::parseNumber((string) ($in["c$k"] ?? '0'), "Koefisien x^$k");
                }
                $result = self::solveDasar($coeffs, $lo, $hi);
            } else {
                $a = self::parseNumber((string) ($in['a'] ?? ''), 'a');
                $b = self::parseNumber((string) ($in['b'] ?? ''), 'b');
                $n = self::parseInteger((string) ($in['n'] ?? ''), 'n');
                $result = match ($kind) {
                    'subst1' => self::solveSubst1($a, $b, $n, $lo, $hi),
                    'subst2' => self::solveSubst2($a, $b, $n, $lo, $hi),
                    'parsial' => self::solveParsial($a, $b, $n, $lo, $hi),
                };
            }

            return ['ok' => true, 'result' => $result, 'error' => null, 'errorType' => null];
        } catch (UnsupportedInput $e) {
            return ['ok' => false, 'result' => null, 'error' => $e->getMessage(), 'errorType' => 'Input tidak didukung'];
        } catch (InputError $e) {
            return ['ok' => false, 'result' => null, 'error' => $e->getMessage(), 'errorType' => 'Input tidak valid'];
        }
    }

    // ------------------------------------------------------------------ parsing
    public static function parseNumber(string $text, string $name): R
    {
        $s = str_replace([',', ' '], ['.', ''], trim($text));
        if ($s === '') {
            throw new InputError("$name belum diisi.");
        }
        if (strlen($s) > 18 || !preg_match('/^[+-]?\d+(\.\d+)?(\/\d+)?$/', $s)) {
            throw new InputError(
                "$name = '$text' bukan angka yang valid. Gunakan bilangan bulat, desimal (0,5), atau pecahan (1/2)."
            );
        }
        $s = ltrim($s, '+');
        if (str_contains($s, '/')) {
            [$p, $q] = explode('/', $s);
            if (R::of($q)->isZero()) {
                throw new InputError("$name: penyebut pecahan tidak boleh nol.");
            }

            return R::of($p)->dividedBy($q);
        }

        return R::of($s);
    }

    public static function parseInteger(string $text, string $name): int
    {
        $q = self::parseNumber($text, $name);
        if (!$q->getDenominator()->isEqualTo(1)) {
            throw new UnsupportedInput(
                "$name harus bilangan bulat (templat ini hanya untuk pangkat bulat). "
                . 'Pangkat pecahan menghasilkan akar yang tidak dibahas pada templat ini.'
            );
        }
        if ($q->abs()->isGreaterThan(self::MAX_ABS_N)) {
            throw new UnsupportedInput("$name dibatasi |n| ≤ " . self::MAX_ABS_N . ' agar hasil tetap terbaca.');
        }

        return $q->toInt();
    }

    // ------------------------------------------------------------------ pembantu kecil
    /** @return array{0: string, 1: string} */
    private static function t(string $s): array
    {
        return ['text', $s];
    }

    /** @return array{0: string, 1: string} */
    private static function l(string $s): array
    {
        return ['tex', $s];
    }

    /** @param list<array{0: string, 1: string}> $items */
    private static function step(string $title, array $items): array
    {
        return ['title' => $title, 'items' => $items];
    }

    private static function fr(R $q): string
    {
        return Tex::fr($q);
    }

    private static function fp(R $q): string
    {
        return Tex::fp($q);
    }

    private static function fs(R $q): string
    {
        return Tex::fs($q);
    }

    private static function min(R $a, R $b): R
    {
        return $a->isLessThan($b) ? $a : $b;
    }

    private static function max(R $a, R $b): R
    {
        return $a->isGreaterThan($b) ? $a : $b;
    }

    private static function limits(?R $lo, ?R $hi): string
    {
        return $lo === null ? '' : '_{' . self::fr($lo) . '}^{' . self::fr($hi) . '}';
    }

    // ------------------------------------------------------------------ titik tak terdefinisi
    private static function rootInLin(R $a, R $b, R $lo, R $hi): bool
    {
        $x0 = $b->negated()->dividedBy($a);

        return $x0->isGreaterThanOrEqualTo(self::min($lo, $hi)) && $x0->isLessThanOrEqualTo(self::max($lo, $hi));
    }

    private static function rootInQuad(R $a, R $b, R $lo, R $hi): bool
    {
        $r = $b->negated()->dividedBy($a);
        if ($r->isNegative()) {
            return false;
        }
        $L = self::min($lo, $hi);
        $H = self::max($lo, $hi);
        $sqL = $L->multipliedBy($L);
        $sqH = $H->multipliedBy($H);
        $mn = ($L->isLessThanOrEqualTo(0) && $H->isGreaterThanOrEqualTo(0)) ? R::zero() : self::min($sqL, $sqH);

        return $mn->isLessThanOrEqualTo($r) && $r->isLessThanOrEqualTo(self::max($sqL, $sqH));
    }

    private static function checkSingular(callable $isRoot, ?R $lo, ?R $hi, int $n, string $expr): void
    {
        if ($lo !== null && $n < 0 && $isRoot($lo, $hi)) {
            throw new UnsupportedInput(
                'Pada rentang [' . self::fs(self::min($lo, $hi)) . ', ' . self::fs(self::max($lo, $hi)) . "] nilai $expr menjadi 0, "
                . "padahal pangkat n = $n negatif. Integrannya tidak terdefinisi di titik itu "
                . '(integral tak wajar), sehingga F(b) − F(a) tidak boleh dipakai langsung.'
            );
        }
    }

    // ------------------------------------------------------------------ perakitan hasil
    /**
     * @param list<Term> $Fterms suku-suku antiturunan F(x)
     * @param callable(R): R $fNum integran f(x)
     * @param callable(R): string $fval LaTeX substitusi nilai ke F
     * @param callable(R): array $extraDef langkah tambahan integral tentu (menerima nilainya)
     */
    private static function assemble(
        string $kind,
        string $problem,
        array $steps,
        string $Ftex,
        callable $fNum,
        array $Fterms,
        ?R $lo,
        ?R $hi,
        callable $fval,
        callable $extraDef,
        bool $expand,
    ): array {
        $FNum = static function (R $x) use ($Fterms): R {
            $s = R::zero();
            foreach ($Fterms as $t) {
                $s = $s->plus($t->eval($x));
            }

            return $s;
        };

        $res = [
            'kind' => $kind,
            'problem_tex' => $problem,
            'steps' => $steps,
            'F_tex' => $Ftex,
            'F_expanded_tex' => null,
            'definite' => null,
            'definite_decimal' => null,
            'definite_steps' => [],
            'verify_rows' => [],
            'verify_ok' => true,
            'notes' => [],
        ];

        if ($expand) {
            $poly = [];
            foreach ($Fterms as $t) {
                $poly = Poly::add($poly, $t->expand());
            }
            krsort($poly);
            $items = [];
            foreach ($poly as $k => $c) {
                $items[] = [$c, $k === 0 ? null : Tex::mono($k)];
            }
            $res['F_expanded_tex'] = Tex::addTerms($items);
        }

        if ($lo !== null) {
            $Fhi = $FNum($hi);
            $Flo = $FNum($lo);
            $val = $Fhi->minus($Flo);
            $ds = $extraDef($val);
            $ds[] = self::step('Hitung F(b) − F(a)', [
                self::l('F(' . self::fr($hi) . ') = ' . $fval($hi) . ' = ' . self::fr($Fhi)),
                self::l('F(' . self::fr($lo) . ') = ' . $fval($lo) . ' = ' . self::fr($Flo)),
                self::l('\int' . self::limits($lo, $hi) . ' f(x)\,dx = F(' . self::fr($hi) . ') - F(' . self::fr($lo) . ') = '
                    . self::fr($Fhi) . ' - ' . self::fp($Flo) . ' = ' . self::fr($val)),
                self::t('Pada integral tentu konstanta C tidak ditulis (habis saat dikurangkan).'),
            ]);
            if ($lo->isGreaterThan($hi)) {
                $res['notes'][] = 'Batas bawah lebih besar dari batas atas, sehingga hasil bernilai kebalikan '
                    . '(tanda berubah) dari ∫ dengan batas ditukar.';
            }
            $res['definite'] = self::fs($val);
            $res['definite_decimal'] = $val->getDenominator()->isEqualTo(1) ? null : rtrim(rtrim(number_format($val->toFloat(), 6, '.', ''), '0'), '.');
            $res['definite_steps'] = $ds;
        }

        // Verifikasi: turunkan F(x) secara simbolik lalu bandingkan dengan integran di x = 0, 1, 2
        $rows = [];
        $ok = true;
        foreach ([0, 1, 2] as $x0) {
            $x = R::of($x0);
            try {
                $fx = $fNum($x);
            } catch (MathException) {
                $rows[] = ['x' => $x0, 'fx' => 'tidak terdefinisi', 'dFx' => 'tidak terdefinisi', 'status' => 'dilewati'];
                continue;
            }
            $d = R::zero();
            foreach ($Fterms as $t) {
                foreach ($t->derivative() as $dt) {
                    $d = $d->plus($dt->eval($x));
                }
            }
            $same = $d->isEqualTo($fx);
            $ok = $ok && $same;
            $rows[] = ['x' => $x0, 'fx' => self::fs($fx), 'dFx' => self::fs($d), 'status' => $same ? '✓ sama' : '✗ beda'];
        }
        $res['verify_rows'] = $rows;
        $res['verify_ok'] = $ok;

        return $res;
    }

    // ------------------------------------------------------------------ 1. Dasar (kaidah pangkat)
    /** @param array<int, R> $coeffs pangkat => koefisien */
    public static function solveDasar(array $coeffs, ?R $lo = null, ?R $hi = null): array
    {
        $coeffs = array_filter($coeffs, static fn (R $c) => !$c->isZero());
        if (!$coeffs) {
            throw new UnsupportedInput('Semua koefisien bernilai 0, integrannya f(x) = 0. Isi minimal satu koefisien yang tidak nol.');
        }
        $ks = array_keys($coeffs);
        rsort($ks);

        $fPoly = Tex::addTerms(array_map(static fn (int $k) => [$coeffs[$k], $k === 0 ? null : Tex::mono($k)], $ks));
        $wrap = count($ks) > 1 ? '\left(' . $fPoly . '\right)' : $fPoly;
        $problem = '\int' . self::limits($lo, $hi) . ' ' . $wrap . '\,dx';

        $steps = [self::step('Rumus yang dipakai', [
            self::l('\int c\,x^{k}\,dx = \frac{c}{k+1}\,x^{k+1} + C \quad (k \neq -1)'),
            self::t('Integralkan setiap suku secara terpisah (sifat linear integral).'),
        ])];

        $perTerm = [];
        $Fterms = [];
        $Fitems = [];
        foreach ($ks as $k) {
            $c = $coeffs[$k];
            $newc = $c->dividedBy($k + 1);
            $perTerm[] = self::l(
                '\int ' . Tex::addTerms([[$c, $k === 0 ? null : Tex::mono($k)]]) . '\,dx = \frac{' . self::fr($c) . '}{' . ($k + 1)
                . '}x^{' . ($k + 1) . '} = ' . Tex::addTerms([[$newc, Tex::mono($k + 1)]])
            );
            $Fterms[] = new Term($newc, $k + 1);
            $Fitems[] = [$newc, Tex::mono($k + 1)];
        }
        $steps[] = self::step('Kaidah pangkat per suku', $perTerm);
        $Ftex = Tex::addTerms($Fitems);
        $steps[] = self::step('Gabungkan hasil', [self::l('F(x) = ' . $Ftex . ' + C')]);

        $fNum = static function (R $x) use ($coeffs): R {
            $s = R::zero();
            foreach ($coeffs as $k => $c) {
                $s = $s->plus($k === 0 ? $c : $c->multipliedBy($x->power($k)));
            }

            return $s;
        };
        $fval = static function (R $x0) use ($ks, $coeffs): string {
            $s = '';
            foreach ($ks as $k) {
                $c = $coeffs[$k]->dividedBy($k + 1);
                $term = self::fr($c->abs()) . '\cdot ' . self::fp($x0) . '^{' . ($k + 1) . '}';
                $s = $s === '' ? ($c->isNegative() ? '-' : '') . $term : $s . ($c->isNegative() ? ' - ' : ' + ') . $term;
            }

            return $s;
        };
        $extra = static fn (R $val): array => [
            self::step('Perubahan batas', [self::t('Tanpa substitusi, batas tetap dalam x (tidak ada perubahan batas).')]),
        ];

        return self::assemble('dasar', $problem, $steps, $Ftex, $fNum, $Fterms, $lo, $hi, $fval, $extra, false);
    }

    // ------------------------------------------------------------------ 2. Substitusi 1:  ∫ (ax+b)^n dx
    public static function solveSubst1(R $a, R $b, int $n, ?R $lo = null, ?R $hi = null): array
    {
        if ($a->isZero()) {
            throw new UnsupportedInput('a tidak boleh 0 (jika a = 0, (ax+b)ⁿ adalah konstanta dan tidak perlu substitusi).');
        }
        if ($n === -1) {
            throw new UnsupportedInput(
                'n = −1 tidak didukung pada templat ini. Rumus u^(n+1)/(n+1) membuat penyebut n+1 = 0. '
                . 'Untuk n = −1 hasilnya ln|ax+b|/a + C, yaitu integral logaritma natural (bukan kaidah pangkat).'
            );
        }
        self::checkSingular(static fn ($l, $h) => self::rootInLin($a, $b, $l, $h), $lo, $hi, $n, 'ax+b');

        $m = $n + 1;
        $K = R::one()->dividedBy($a->multipliedBy($m));
        $lin = Tex::lin($a, $b);
        $problem = '\int' . self::limits($lo, $hi) . ' ' . Tex::pw($lin, $n) . '\,dx';
        $dxRel = $a->isEqualTo(1) ? 'dx = du' : 'dx = \frac{du}{' . self::fr($a) . '}';
        $inv = R::one()->dividedBy($a);

        $steps = [
            self::step('Kenali bentuk', [
                self::l('\int (ax+b)^{n}\,dx'),
                self::t('Di sini a = ' . self::fs($a) . ', b = ' . self::fs($b) . ", n = $n."),
            ]),
            self::step('Pilih u dan du', [
                self::l('u = ' . $lin . ' \quad\Rightarrow\quad \frac{du}{dx} = ' . self::fr($a) . ' \quad\Rightarrow\quad ' . $dxRel),
            ]),
            self::step('Substitusikan', [
                self::l('\int ' . Tex::pw($lin, $n) . '\,dx = \int ' . Tex::pw('u', $n) . '\cdot\frac{1}{' . self::fr($a) . '}\,du = '
                    . Tex::coefBody($inv, '\int ' . Tex::pw('u', $n) . '\,du')),
            ]),
            self::step('Kaidah pangkat terhadap u', [
                self::l('\int u^{' . $n . '}\,du = \frac{u^{' . $m . '}}{' . $m . '}'),
                self::l('G(u) = ' . Tex::coefBody($K, Tex::pw('u', $m))),
            ]),
        ];
        $Fcore = Tex::coefBody($K, Tex::pw($lin, $m));
        $steps[] = self::step('Kembalikan u = ax + b', [self::l('F(x) = ' . $Fcore . ' + C')]);

        $fNum = static fn (R $x): R => $a->multipliedBy($x)->plus($b)->power($n);
        $Fterms = [new Term($K, 0, [0 => $b, 1 => $a], $m)];
        $fval = static fn (R $x0): string => self::fr($K) . '\cdot\left(' . self::fr($a->multipliedBy($x0)->plus($b)) . '\right)^{' . $m . '}';
        $extra = static function (R $val) use ($a, $b, $K, $m, $n, $lo, $hi, $inv): array {
            $u1 = $a->multipliedBy($lo)->plus($b);
            $u2 = $a->multipliedBy($hi)->plus($b);
            $chk = $K->multipliedBy($u2->power($m)->minus($u1->power($m)));
            if (!$chk->isEqualTo($val)) {
                throw new \LogicException('Cek batas baru tidak cocok dengan F(b)-F(a)');
            }

            return [self::step('Perubahan batas (u = ax + b)', [
                self::l('x = ' . self::fr($lo) . ' \Rightarrow u = ' . self::fr($a) . '\cdot' . self::fp($lo) . ' + ' . self::fp($b) . ' = ' . self::fr($u1)),
                self::l('x = ' . self::fr($hi) . ' \Rightarrow u = ' . self::fr($a) . '\cdot' . self::fp($hi) . ' + ' . self::fp($b) . ' = ' . self::fr($u2)),
                self::l('\int_{' . self::fr($u1) . '}^{' . self::fr($u2) . '} ' . Tex::coefBody($inv, Tex::pw('u', $n)) . '\,du'
                    . ' = \Big[' . Tex::coefBody($K, Tex::pw('u', $m)) . '\Big]_{' . self::fr($u1) . '}^{' . self::fr($u2) . '}'
                    . ' = ' . self::fr($K) . '\left(' . self::fp($u2) . '^{' . $m . '} - ' . self::fp($u1) . '^{' . $m . '}\right) = ' . self::fr($chk)),
                self::t('Hasil dengan batas baru (u) sama dengan F(b) − F(a) di bawah ini.'),
            ])];
        };

        return self::assemble('subst1', $problem, $steps, $Fcore, $fNum, $Fterms, $lo, $hi, $fval, $extra, $n >= 0);
    }

    // ------------------------------------------------------------------ 3. Substitusi 2:  ∫ x (ax²+b)^n dx
    public static function solveSubst2(R $a, R $b, int $n, ?R $lo = null, ?R $hi = null): array
    {
        if ($a->isZero()) {
            throw new UnsupportedInput('a tidak boleh 0 (du = 2ax dx akan bernilai 0, substitusi tidak berlaku).');
        }
        if ($n === -1) {
            throw new UnsupportedInput(
                'n = −1 tidak didukung pada templat ini. Rumus u^(n+1)/(n+1) membuat penyebut n+1 = 0. '
                . 'Untuk n = −1 hasilnya ln|ax²+b|/(2a) + C, yaitu integral logaritma natural.'
            );
        }
        self::checkSingular(static fn ($l, $h) => self::rootInQuad($a, $b, $l, $h), $lo, $hi, $n, 'ax²+b');

        $m = $n + 1;
        $twoA = $a->multipliedBy(2);
        $K = R::one()->dividedBy($twoA->multipliedBy($m));
        $inv = R::one()->dividedBy($twoA);
        $quad = Tex::quad($a, $b);
        $pn = Tex::pw($quad, $n);
        $problem = '\int' . self::limits($lo, $hi) . ' x' . ($pn === '1' ? '' : '\,' . $pn) . '\,dx';

        $steps = [
            self::step('Kenali bentuk', [
                self::l('\int x\,(ax^{2}+b)^{n}\,dx'),
                self::t('Di sini a = ' . self::fs($a) . ', b = ' . self::fs($b) . ", n = $n."),
            ]),
            self::step('Pilih u dan du', [
                self::l('u = ' . $quad . ' \quad\Rightarrow\quad du = ' . self::fr($twoA) . 'x\,dx \quad\Rightarrow\quad x\,dx = \frac{du}{' . self::fr($twoA) . '}'),
                self::t("Faktor x di depan tepat 'dipakai' oleh du, jadi tersisa u saja."),
            ]),
            self::step('Substitusikan', [
                self::l('\int x\,' . $pn . '\,dx = \int ' . Tex::pw('u', $n) . '\cdot\frac{du}{' . self::fr($twoA) . '} = '
                    . Tex::coefBody($inv, '\int ' . Tex::pw('u', $n) . '\,du')),
            ]),
            self::step('Kaidah pangkat terhadap u', [
                self::l('\int u^{' . $n . '}\,du = \frac{u^{' . $m . '}}{' . $m . '}'),
                self::l('G(u) = ' . Tex::coefBody($K, Tex::pw('u', $m))),
            ]),
        ];
        $Fcore = Tex::coefBody($K, Tex::pw($quad, $m));
        $steps[] = self::step('Kembalikan u = ax² + b', [self::l('F(x) = ' . $Fcore . ' + C')]);

        $fNum = static fn (R $x): R => $x->multipliedBy($a->multipliedBy($x)->multipliedBy($x)->plus($b)->power($n));
        $Fterms = [new Term($K, 0, [0 => $b, 2 => $a], $m)];
        $fval = static fn (R $x0): string => self::fr($K) . '\cdot\left(' . self::fr($a->multipliedBy($x0)->multipliedBy($x0)->plus($b)) . '\right)^{' . $m . '}';
        $extra = static function (R $val) use ($a, $b, $K, $m, $n, $lo, $hi, $inv): array {
            $u1 = $a->multipliedBy($lo)->multipliedBy($lo)->plus($b);
            $u2 = $a->multipliedBy($hi)->multipliedBy($hi)->plus($b);
            $chk = $K->multipliedBy($u2->power($m)->minus($u1->power($m)));
            if (!$chk->isEqualTo($val)) {
                throw new \LogicException('Cek batas baru tidak cocok dengan F(b)-F(a)');
            }

            return [self::step('Perubahan batas (u = ax² + b)', [
                self::l('x = ' . self::fr($lo) . ' \Rightarrow u = ' . self::fr($a) . '\cdot' . self::fp($lo) . '^{2} + ' . self::fp($b) . ' = ' . self::fr($u1)),
                self::l('x = ' . self::fr($hi) . ' \Rightarrow u = ' . self::fr($a) . '\cdot' . self::fp($hi) . '^{2} + ' . self::fp($b) . ' = ' . self::fr($u2)),
                self::l('\int_{' . self::fr($u1) . '}^{' . self::fr($u2) . '} ' . Tex::coefBody($inv, Tex::pw('u', $n)) . '\,du'
                    . ' = \Big[' . Tex::coefBody($K, Tex::pw('u', $m)) . '\Big]_{' . self::fr($u1) . '}^{' . self::fr($u2) . '}'
                    . ' = ' . self::fr($K) . '\left(' . self::fp($u2) . '^{' . $m . '} - ' . self::fp($u1) . '^{' . $m . '}\right) = ' . self::fr($chk)),
                self::t('Hasil dengan batas baru (u) sama dengan F(b) − F(a) di bawah ini.'),
            ])];
        };

        return self::assemble('subst2', $problem, $steps, $Fcore, $fNum, $Fterms, $lo, $hi, $fval, $extra, $n >= 0);
    }

    // ------------------------------------------------------------------ 4. Parsial:  ∫ x (ax+b)^n dx
    public static function solveParsial(R $a, R $b, int $n, ?R $lo = null, ?R $hi = null): array
    {
        if ($a->isZero()) {
            throw new UnsupportedInput('a tidak boleh 0 (a muncul sebagai penyebut pada hasil).');
        }
        if ($n === -1 || $n === -2) {
            throw new UnsupportedInput(
                "n = $n tidak didukung pada templat ini. Hasil memuat penyebut (n+1) dan (n+2); "
                . "untuk n = $n salah satunya bernilai 0 dan integralnya melibatkan ln|ax+b|."
            );
        }
        self::checkSingular(static fn ($l, $h) => self::rootInLin($a, $b, $l, $h), $lo, $hi, $n, 'ax+b');

        $m1 = $n + 1;
        $m2 = $n + 2;
        $K1 = R::one()->dividedBy($a->multipliedBy($m1));
        $K2 = R::one()->dividedBy($a->multipliedBy($a)->multipliedBy($m1)->multipliedBy($m2));
        $lin = Tex::lin($a, $b);
        $pn = Tex::pw($lin, $n);
        $problem = '\int' . self::limits($lo, $hi) . ' x' . ($pn === '1' ? '' : '\,' . $pn) . '\,dx';
        $vTex = Tex::coefBody($K1, Tex::pw($lin, $m1));

        $steps = [
            self::step('Rumus integral parsial', [self::l('\int u\,dv = uv - \int v\,du')]),
            self::step('Pilih u dan dv', [
                self::l('u = x \quad\Rightarrow\quad du = dx'),
                self::l('dv = ' . $pn . '\,dx'),
                self::t('u = x dipilih karena turunannya sederhana (du = dx), sedangkan dv mudah diintegralkan.'),
            ]),
            self::step('Cari v = ∫ dv (substitusi w = ax + b)', [
                self::l('v = \int ' . $pn . '\,dx = ' . $vTex),
            ]),
            self::step('Terapkan rumus parsial', [
                self::l('\int x\,' . $pn . '\,dx = x\cdot\left(' . $vTex . '\right) - \int ' . $vTex . '\,dx'),
            ]),
            self::step('Hitung integral sisa', [
                self::l('\int ' . $vTex . '\,dx = ' . self::fr($K1) . '\cdot\frac{' . Tex::pw($lin, $m2) . '}{' . self::fr($a->multipliedBy($m2)) . '}'
                    . ' = ' . Tex::coefBody($K2, Tex::pw($lin, $m2))),
            ]),
        ];
        $Fcore = Tex::addTerms([[$K1, 'x' . Tex::pw($lin, $m1)], [$K2->negated(), Tex::pw($lin, $m2)]]);
        $steps[] = self::step('Gabungkan', [self::l('F(x) = ' . $Fcore . ' + C')]);

        $linPoly = [0 => $b, 1 => $a];
        $fNum = static fn (R $x): R => $x->multipliedBy($a->multipliedBy($x)->plus($b)->power($n));
        $Fterms = [new Term($K1, 1, $linPoly, $m1), new Term($K2->negated(), 0, $linPoly, $m2)];
        $fval = static function (R $x0) use ($a, $b, $K1, $K2, $m1, $m2): string {
            $base = $a->multipliedBy($x0)->plus($b);

            return self::fr($K1) . '\cdot ' . self::fp($x0) . '\cdot\left(' . self::fr($base) . '\right)^{' . $m1 . '}'
                . ' - ' . self::fr($K2) . '\cdot\left(' . self::fr($base) . '\right)^{' . $m2 . '}';
        };
        $extra = static function (R $val) use ($a, $b, $K1, $K2, $m1, $m2, $lin, $lo, $hi): array {
            $bnd = static fn (R $x0): R => $K1->multipliedBy($x0)->multipliedBy($a->multipliedBy($x0)->plus($b)->power($m1));
            $inn = static fn (R $x0): R => $K2->multipliedBy($a->multipliedBy($x0)->plus($b)->power($m2));
            $uv = $bnd($hi)->minus($bnd($lo));
            $iv = $inn($hi)->minus($inn($lo));
            if (!$uv->minus($iv)->isEqualTo($val)) {
                throw new \LogicException('Cek bagian-bagian tidak cocok dengan F(b)-F(a)');
            }
            $lim = '_{' . self::fr($lo) . '}^{' . self::fr($hi) . '}';

            return [self::step('Batas pada integral parsial', [
                self::t('Pada integral parsial batas tetap dalam x (tidak ada variabel pengganti), tetapi rumusnya ditulis dengan batas: ∫ u dv = [uv] − ∫ v du.'),
                self::l('\Big[uv\Big]' . $lim . ' = \Big[' . Tex::coefBody($K1, 'x' . Tex::pw($lin, $m1)) . '\Big]' . $lim . ' = ' . self::fr($uv)),
                self::l('\int' . $lim . ' v\,du = \Big[' . Tex::coefBody($K2, Tex::pw($lin, $m2)) . '\Big]' . $lim . ' = ' . self::fr($iv)),
                self::l('\int' . $lim . ' u\,dv = ' . self::fr($uv) . ' - ' . self::fp($iv) . ' = ' . self::fr($uv->minus($iv))),
            ])];
        };

        return self::assemble('parsial', $problem, $steps, $Fcore, $fNum, $Fterms, $lo, $hi, $fval, $extra, $n >= 0);
    }
}
