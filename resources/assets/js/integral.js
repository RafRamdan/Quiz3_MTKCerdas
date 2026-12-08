/* Perilaku halaman Kalkulator Integral (Kasus E) */
(function () {
    'use strict';

    const kind = document.getElementById('kind');
    const templates = JSON.parse(kind.dataset.templates);

    // Tampilkan kolom isian sesuai jenis integral + perbarui rumus templat
    function sync() {
        const dasar = kind.value === 'dasar';
        document.getElementById('box-dasar').hidden = !dasar;
        document.getElementById('box-abn').hidden = dasar;

        const el = document.getElementById('template');
        if (window.katex) {
            katex.render(templates[kind.value], el, {displayMode: true, throwOnError: false});
        } else {
            el.textContent = '\\[ ' + templates[kind.value] + ' \\]';
        }
    }

    kind.addEventListener('change', sync);

    // Render semua rumus \[ ... \] di halaman dengan KaTeX (bila berhasil dimuat dari CDN)
    window.addEventListener('DOMContentLoaded', function () {
        if (window.renderMathInElement) {
            renderMathInElement(document.body, {
                delimiters: [{left: '\\[', right: '\\]', display: true}],
                throwOnError: false
            });
        }
    });
})();
