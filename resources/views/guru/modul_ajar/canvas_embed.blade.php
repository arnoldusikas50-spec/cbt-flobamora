<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pratinjau {{ $modul->judul }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 12px;
            background: #f1f5f9;
            font-family: 'Segoe UI', Calibri, Arial, sans-serif;
            overflow-x: auto;
        }
        #a4-preview-canvas {
            margin: 0 auto;
            box-shadow: 0 10px 25px rgba(15, 23, 42, .18);
        }
    </style>
</head>
<body>
    @include('guru.modul_ajar.partials.canvas-a4')

    <script>
        // Skalakan halaman A4 agar pas di lebar iframe, bukan terpotong di kanan.
        (function () {
            var canvas = document.getElementById('a4-preview-canvas');
            if (!canvas) return;
            var PAGE_WIDTH = 794; // 210mm pada 96 dpi

            function fit() {
                var available = document.documentElement.clientWidth - 24;
                var scale = Math.min(1, available / PAGE_WIDTH);
                canvas.style.zoom = scale;
            }

            fit();
            window.addEventListener('resize', fit);
        })();
    </script>
</body>
</html>
