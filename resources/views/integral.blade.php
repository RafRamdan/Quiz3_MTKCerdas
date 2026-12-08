<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Integral Dasar dan Teknik Integrasi</title>
    {{-- KaTeX untuk menampilkan rumus (butuh internet; tanpa internet rumus tampil sebagai teks LaTeX) --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js"></script>
    <link rel="stylesheet" href="{{ asset('assets/css/integral.css') }}">
</head>

<body>
    <div class="wrap">
        <aside>
            <h2>Panduan singkat</h2>
            <ol class="small" style="padding-left:18px;margin-top:0">
                <li>Pilih <b>jenis integral</b>.</li>
                <li>Isi koefisien dan <b>n</b> (bilangan bulat).</li>
                <li>Isi <b>kedua batas</b> untuk integral tentu; kosongkan keduanya untuk tak tentu.</li>
                <li>Tekan <b>Hitung</b>.</li>
            </ol>
            <p class="small">Angka boleh bulat (<code>3</code>), desimal (<code>0,5</code>) atau pecahan (<code>1/2</code>).</p>
            <hr>
            <h2>Contoh cepat</h2>
            <ul class="presets">
                @foreach ($presets as $label => $params)
                <li><a href="{{ route('integral', $params) }}">{{ $label }}</a></li>
                @endforeach
            </ul>
            <hr>
            <h2>Rumus</h2>
            <div class="tex">\[ \int x^{k}dx=\frac{x^{k+1}}{k+1}+C \]</div>
            <div class="tex">\[ \int u\,dv = uv-\int v\,du \]</div>
            <div class="tex">\[ \int_a^b f\,dx = F(b)-F(a) \]</div>
        </aside>

        <main>
            <section>
                <h1>∫ Integral Dasar dan Teknik Integrasi</h1>
                <p class="sub">Matematika Dasar (RL118) · Kasus E · hasil dalam pecahan eksak, diverifikasi dengan menurunkan kembali F(x).</p>

                <form method="get" action="{{ route('integral') }}">
                    <label for="kind">Jenis integral</label>
                    <select id="kind" name="kind" data-templates="{{ json_encode($templates) }}">
                        @foreach ($kindLabels as $value => $label)
                        <option value="{{ $value }}" @selected($input['kind']===$value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="tex" id="template" style="margin:10px 0">\[ {{ $templates[$input['kind']] ?? $templates['dasar'] }} \]</div>

                    <div id="box-dasar" @if ($input['kind'] !=='dasar' ) hidden @endif>
                        <label>Koefisien polinom f(x) (isi 0 untuk suku yang tidak ada)</label>
                        <div class="grid6">
                            @foreach ([5, 4, 3, 2, 1, 0] as $k)
                            <div>
                                <label for="c{{ $k }}">{{ $k > 1 ? "x^$k" : ($k === 1 ? 'x' : 'konstanta') }}</label>
                                <input id="c{{ $k }}" name="c{{ $k }}" value="{{ $input["c$k"] }}" autocomplete="off">
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <div id="box-abn" @if ($input['kind']==='dasar' ) hidden @endif>
                        <div class="grid3">
                            <div><label for="a">a</label><input id="a" name="a" value="{{ $input['a'] }}" autocomplete="off"></div>
                            <div><label for="b">b</label><input id="b" name="b" value="{{ $input['b'] }}" autocomplete="off"></div>
                            <div><label for="n">n (bilangan bulat)</label><input id="n" name="n" value="{{ $input['n'] }}" autocomplete="off"></div>
                        </div>
                    </div>

                    <h3>Batas integral (opsional)</h3>
                    <div class="grid2">
                        <div><label for="lo">Batas bawah (a)</label><input id="lo" name="lo" value="{{ $input['lo'] }}" placeholder="kosong = integral tak tentu" autocomplete="off"></div>
                        <div><label for="hi">Batas atas (b)</label><input id="hi" name="hi" value="{{ $input['hi'] }}" placeholder="kosong = integral tak tentu" autocomplete="off"></div>
                    </div>
                    <button type="submit">Hitung</button>
                </form>
            </section>

            @if (! $out['ok'])
            <section>
                <div class="box err"><b>{{ $out['errorType'] }}.</b> {{ $out['error'] }}</div>
            </section>
            @else
            @php($res = $out['result'])
            <section>
                <h2>Soal</h2>
                <div class="tex">\[ {{ $res['problem_tex'] }} \]</div>

                <h2 style="margin-top:20px">Langkah penyelesaian</h2>
                @foreach ($res['steps'] as $i => $step)
                <div class="step-title">{{ $i + 1 }}. {{ $step['title'] }}</div>
                @foreach ($step['items'] as [$type, $content])
                @if ($type === 'tex')
                <div class="tex">\[ {{ $content }} \]</div>
                @else
                <p class="small" style="margin:4px 0">{{ $content }}</p>
                @endif
                @endforeach
                @endforeach
            </section>

            <section>
                <h2>Hasil integral tak tentu</h2>
                <div class="tex">\[ F(x) = {{ $res['F_tex'] }} + C \]</div>
                @if ($res['F_expanded_tex'])
                <p class="small">Bentuk dijabarkan (boleh berbeda dari F(x) di atas hanya oleh sebuah konstanta, karena konstanta itu terserap ke dalam C):</p>
                <div class="tex">\[ = {{ $res['F_expanded_tex'] }} + C \]</div>
                @endif
            </section>

            @if ($res['definite'] !== null)
            <section>
                <h2>Integral tentu</h2>
                @foreach ($res['definite_steps'] as $i => $step)
                <div class="step-title">{{ $i + 1 }}. {{ $step['title'] }}</div>
                @foreach ($step['items'] as [$type, $content])
                @if ($type === 'tex')
                <div class="tex">\[ {{ $content }} \]</div>
                @else
                <p class="small" style="margin:4px 0">{{ $content }}</p>
                @endif
                @endforeach
                @endforeach
                <div class="box ok">
                    Nilai integral tentu dari {{ $input['lo'] }} sampai {{ $input['hi'] }} =
                    <b>{{ $res['definite'] }}</b>@if ($res['definite_decimal']) (≈ {{ $res['definite_decimal'] }})@endif
                </div>
                @foreach ($res['notes'] as $note)
                <div class="box info">{{ $note }}</div>
                @endforeach
            </section>
            @endif

            <section>
                <h2>Verifikasi: turunkan F(x), bandingkan dengan integran</h2>
                <p class="small">F′(x) dihitung secara simbolik (aturan hasil kali dan rantai), lalu dibandingkan dengan f(x) di x = 0, 1, 2.</p>
                <table>
                    <thead>
                        <tr>
                            <th>x</th>
                            <th>f(x)</th>
                            <th>F′(x)</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($res['verify_rows'] as $row)
                        <tr>
                            <td>{{ $row['x'] }}</td>
                            <td>{{ $row['fx'] }}</td>
                            <td>{{ $row['dFx'] }}</td>
                            <td>{{ $row['status'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($res['verify_ok'])
                <div class="box ok">Verifikasi lulus: F′(x) = f(x) pada semua titik uji yang terdefinisi.</div>
                @else
                <div class="box err">Verifikasi gagal pada sedikitnya satu titik — periksa input.</div>
                @endif
            </section>
            @endif
        </main>
    </div>

    <script defer src="{{ asset('assets/js/integral.js') }}"></script>
</body>

</html>