<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Integral\InputError;
use App\Services\Integral\IntegralEngine as E;
use App\Services\Integral\UnsupportedInput;
use Brick\Math\BigRational as R;
use PHPUnit\Framework\TestCase;

class IntegralEngineTest extends TestCase
{
    private function q(int|string $v): R
    {
        return R::of($v);
    }

    private function assertVerified(array $r): void
    {
        $this->assertTrue($r['verify_ok'], json_encode($r['verify_rows']));
    }

    public function test_1_dasar_tentu(): void // ∫0..2 (3x²−2x)dx = x³−x²; tentu = 4
    {
        $r = E::solveDasar([2 => $this->q(3), 1 => $this->q(-2)], $this->q(0), $this->q(2));
        $this->assertVerified($r);
        $this->assertSame('x^{3} - x^{2}', $r['F_tex']);
        $this->assertSame('4', $r['definite']);
    }

    public function test_2_subst2_tentu(): void // ∫0..1 x(x²+1)³ dx = 15/8
    {
        $r = E::solveSubst2($this->q(1), $this->q(1), 3, $this->q(0), $this->q(1));
        $this->assertVerified($r);
        $this->assertSame('15/8', $r['definite']);
        $this->assertSame('\frac{\left(x^{2} + 1\right)^{4}}{8}', $r['F_tex']);
    }

    public function test_3_parsial_n1(): void // setara x³/3 + x²/2 + C ; tentu 0..1 = 5/6
    {
        $r = E::solveParsial($this->q(1), $this->q(1), 1, $this->q(0), $this->q(1));
        $this->assertVerified($r);
        $this->assertSame('5/6', $r['definite']);
        // beda konstanta −1/6 dengan x³/3 + x²/2, terserap ke C
        $this->assertSame('\frac{x^{3}}{3} + \frac{x^{2}}{2} - \frac{1}{6}', $r['F_expanded_tex']);
    }

    public function test_4_batas_terbalik(): void // ∫2..0 x dx = −2
    {
        $r = E::solveDasar([1 => $this->q(1)], $this->q(2), $this->q(0));
        $this->assertVerified($r);
        $this->assertSame('-2', $r['definite']);
    }

    public function test_5_subst1_tentu(): void // ∫0..1 (2x+1)³ dx = 10
    {
        $r = E::solveSubst1($this->q(2), $this->q(1), 3, $this->q(0), $this->q(1));
        $this->assertVerified($r);
        $this->assertSame('10', $r['definite']);
    }

    public function test_6_tolak_n_minus1(): void
    {
        foreach ([
            fn () => E::solveSubst1($this->q(1), $this->q(0), -1),
            fn () => E::solveSubst2($this->q(1), $this->q(1), -1),
            fn () => E::solveParsial($this->q(1), $this->q(0), -1),
            fn () => E::solveParsial($this->q(1), $this->q(0), -2),
        ] as $call) {
            try {
                $call();
                $this->fail('seharusnya ditolak');
            } catch (UnsupportedInput) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_7_parsial_tentu(): void // ∫0..1 x(2x+1)² dx = 17/6
    {
        $r = E::solveParsial($this->q(2), $this->q(1), 2, $this->q(0), $this->q(1));
        $this->assertVerified($r);
        $this->assertSame('17/6', $r['definite']);
    }

    public function test_8_pangkat_negatif(): void
    {
        $r = E::solveSubst1($this->q(1), $this->q(0), -2, $this->q(1), $this->q(2)); // ∫1..2 x⁻² dx = 1/2
        $this->assertVerified($r);
        $this->assertSame('1/2', $r['definite']);

        $this->expectException(UnsupportedInput::class); // melewati x = 0
        E::solveSubst1($this->q(1), $this->q(0), -2, $this->q(-1), $this->q(1));
    }

    public function test_8b_pangkat_negatif_kuadrat(): void
    {
        $this->expectException(UnsupportedInput::class); // x²−1 = 0 di x = 1
        E::solveSubst2($this->q(1), $this->q(-1), -2, $this->q(0), $this->q(2));
    }

    public function test_9_pecahan(): void // a = 1/2, b = 1/3, n = 2 ; F(2)-F(0) = 14/9
    {
        $r = E::solveSubst1(R::of('1/2'), R::of('1/3'), 2, $this->q(0), $this->q(2));
        $this->assertVerified($r);
        $this->assertSame('14/9', $r['definite']);
    }

    public function test_10_input_tidak_valid(): void
    {
        foreach (['', 'abc', '1/0', '2**3', "__import__('os')", '1e9999', '1/2/3'] as $bad) {
            try {
                E::parseNumber($bad, 'x');
                $this->fail("seharusnya ditolak: $bad");
            } catch (InputError) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertTrue(E::parseNumber('0,5', 'x')->isEqualTo(R::of('1/2')));
        $this->assertTrue(E::parseNumber('+3', 'x')->isEqualTo(3));

        foreach (['1/2', '99'] as $bad) {
            try {
                E::parseInteger($bad, 'n');
                $this->fail("seharusnya ditolak: $bad");
            } catch (UnsupportedInput) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_11_verifikasi_PDF(): void // (x²+1)⁴/8 lulus verifikasi di x = 0, 1, 2
    {
        $r = E::solveSubst2($this->q(1), $this->q(1), 3);
        $this->assertVerified($r);
        $this->assertSame(['✓ sama', '✓ sama', '✓ sama'], array_column($r['verify_rows'], 'status'));
        $this->assertSame(['0', '8', '250'], array_column($r['verify_rows'], 'dFx'));
    }

    public function test_12_run_menangkap_error(): void
    {
        $out = E::run(['kind' => 'subst1', 'a' => '1', 'b' => '0', 'n' => '-1']);
        $this->assertFalse($out['ok']);
        $this->assertSame('Input tidak didukung', $out['errorType']);

        $out = E::run(['kind' => 'subst1', 'a' => 'x', 'b' => '0', 'n' => '2']);
        $this->assertSame('Input tidak valid', $out['errorType']);

        $out = E::run(['kind' => 'dasar', 'c2' => '3', 'c1' => '-2', 'lo' => '0']); // batas tak lengkap
        $this->assertSame('Input tidak valid', $out['errorType']);

        $out = E::run(['kind' => 'dasar', 'c2' => '3', 'c1' => '-2', 'lo' => '0', 'hi' => '2']);
        $this->assertTrue($out['ok']);
        $this->assertSame('4', $out['result']['definite']);
    }
}
