<?php

namespace Tests\Feature;

use Tests\TestCase;

class IntegralPageTest extends TestCase
{
    public function test_halaman_default_tampil_dengan_hasil_4(): void
    {
        $this->get('/')->assertOk()->assertSee('Verifikasi lulus', false)->assertSee('<b>4</b>', false);
    }

    public function test_contoh_substitusi_15_per_8(): void
    {
        $this->get('/?kind=subst2&a=1&b=1&n=3&lo=0&hi=1')->assertOk()->assertSee('15/8');
    }

    public function test_n_minus_1_ditolak_dengan_penjelasan(): void
    {
        $this->get('/?kind=subst1&a=1&b=0&n=-1')->assertOk()->assertSee('Input tidak didukung');
    }

    public function test_input_jahat_tidak_dieksekusi(): void
    {
        $this->get('/?kind=subst1&a=1&b=0&n=' . urlencode("__import__('os')"))
            ->assertOk()->assertSee('Input tidak valid');
        $this->get('/?kind[]=x&a[]=1')->assertOk();
    }
}
