{{--
    Tema terang/gelap. Default terang, pilihan disimpan di localStorage key "ss-theme" (terang | gelap).
    Dipasang di <head> sebelum CSS supaya halaman tidak berkedip.
    Di panel Filament, pilihan ini disinkronkan dengan tombol tema bawaan Filament.
--}}
<script>
    (function () {
        var KEY = 'ss-theme';
        var root = document.documentElement;
        var saved = null;
        try { saved = localStorage.getItem(KEY); } catch (e) {}
        var dark = saved === 'gelap';

        @if ($filament ?? false)
            try {
                if (saved) {
                    localStorage.setItem('filament:theme:mode', dark ? 'dark' : 'light');
                } else if (!localStorage.getItem('filament:theme:mode')) {
                    localStorage.setItem('filament:theme:mode', 'light');
                }
            } catch (e) {}
            root.classList.toggle('dark', dark);
            window.addEventListener('theme-changed', function (event) {
                var mode = event.detail;
                if (mode === 'system') {
                    mode = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                }
                try { localStorage.setItem(KEY, mode === 'dark' ? 'gelap' : 'terang'); } catch (e) {}
            });
        @else
            root.classList.toggle('th-dark', dark);
            root.classList.toggle('th-light', !dark);
            window.ssToggleTheme = function () {
                var next = root.classList.contains('th-dark') ? 'terang' : 'gelap';
                try { localStorage.setItem(KEY, next); } catch (e) {}
                root.classList.toggle('th-dark', next === 'gelap');
                root.classList.toggle('th-light', next !== 'gelap');
                document.querySelector('meta[name="theme-color"]')?.setAttribute('content', next === 'gelap' ? '#140F2A' : '#6A4DFF');
            };
        @endif
    })();
</script>
