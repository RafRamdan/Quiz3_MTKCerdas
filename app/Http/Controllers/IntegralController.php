<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Integral\IntegralEngine;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IntegralController extends Controller
{
    private const KIND_LABELS = [
        'dasar' => 'Integral dasar (kaidah pangkat)',
        'subst1' => 'Substitusi 1:  ∫ (ax + b)ⁿ dx',
        'subst2' => 'Substitusi 2:  ∫ x (ax² + b)ⁿ dx',
        'parsial' => 'Parsial:  ∫ x (ax + b)ⁿ dx',
    ];

    private const TEMPLATES = [
        'dasar' => '\int (c_5x^5 + c_4x^4 + c_3x^3 + c_2x^2 + c_1x + c_0)\,dx',
        'subst1' => '\int (ax+b)^{n}\,dx',
        'subst2' => '\int x\,(ax^{2}+b)^{n}\,dx',
        'parsial' => '\int x\,(ax+b)^{n}\,dx',
    ];

    /** Contoh cepat: label => parameter query. */
    private const PRESETS = [
        'Dasar: ∫₀² (3x² − 2x) dx' => ['kind' => 'dasar', 'c2' => '3', 'c1' => '-2', 'lo' => '0', 'hi' => '2'],
        'Substitusi 2: ∫₀¹ x(x² + 1)³ dx' => ['kind' => 'subst2', 'a' => '1', 'b' => '1', 'n' => '3', 'lo' => '0', 'hi' => '1'],
        'Parsial: ∫ x(x + 1) dx (n = 1)' => ['kind' => 'parsial', 'a' => '1', 'b' => '1', 'n' => '1'],
        'Batas terbalik: ∫₂⁰ x dx' => ['kind' => 'dasar', 'c1' => '1', 'lo' => '2', 'hi' => '0'],
        'Substitusi 1: ∫₀¹ (2x + 1)³ dx' => ['kind' => 'subst1', 'a' => '2', 'b' => '1', 'n' => '3', 'lo' => '0', 'hi' => '1'],
        'Pangkat negatif: ∫₁² x⁻² dx' => ['kind' => 'subst1', 'a' => '1', 'b' => '0', 'n' => '-2', 'lo' => '1', 'hi' => '2'],
        'DITOLAK: n = −1 (substitusi 1)' => ['kind' => 'subst1', 'a' => '1', 'b' => '0', 'n' => '-1'],
        'DITOLAK: ∫₋₁¹ x⁻² dx (tak terdefinisi)' => ['kind' => 'subst1', 'a' => '1', 'b' => '0', 'n' => '-2', 'lo' => '-1', 'hi' => '1'],
    ];

    public function index(Request $request): View
    {
        $blank = ['kind' => 'dasar', 'a' => '1', 'b' => '0', 'n' => '2', 'lo' => '', 'hi'
            => '', 'c0' => '0', 'c1' => '0', 'c2' => '0', 'c3' => '0', 'c4' => '0', 'c5' => '0'];

        if ($request->query->count() === 0) {
            $input = array_merge($blank, ['c2' => '3', 'c1' => '-2', 'lo' => '0', 'hi' => '2']);
        } else {
            $input = $blank;
            foreach ($blank as $key => $_) {
                $v = $request->query($key);
                if (is_string($v)) {
                    $input[$key] = mb_substr($v, 0, 40);
                }
            }
        }

        $out = IntegralEngine::run($input);

        return view('integral', [
            'input' => $input,
            'kindLabels' => self::KIND_LABELS,
            'templates' => self::TEMPLATES,
            'presets' => self::PRESETS,
            'out' => $out,
        ]);
    }
}
