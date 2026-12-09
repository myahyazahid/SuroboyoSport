{{--
    Tema. Aplikasi pemain selalu terang (tanpa tombol ganti tema).
    Di panel Filament, pilihan terang/gelap disimpan di localStorage key "ss-theme" (terang | gelap)
    dan disinkronkan dengan tombol tema bawaan Filament. Dipasang di <head> sebelum CSS supaya tidak berkedip.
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
            // Aplikasi pemain hanya punya tema terang.
            root.classList.remove('th-dark');
            root.classList.add('th-light');
        @endif
    })();
</script>
