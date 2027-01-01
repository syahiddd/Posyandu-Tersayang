<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <meta name="theme-color" content="#fafaf7">

        <style>
            /* Tetap tersedia ketika JavaScript atau stylesheet gagal dimuat. */
            #pemulihan-aplikasi {
                margin-inline: auto;
                max-width: 28rem;
                padding: 1.5rem;
                visibility: hidden;
                animation: tampil-pemulihan 0s 3s forwards;
            }

            #app:not(:empty) + #pemulihan-aplikasi {
                display: none;
            }

            @keyframes tampil-pemulihan {
                to { visibility: visible; }
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/manifest.webmanifest" crossorigin="use-credentials">

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Posyandu Lima Meja') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
        <main id="pemulihan-aplikasi">
            <h1 class="mb-2 text-judul-1">Halaman belum bisa dimuat</h1>
            <p class="mb-4">Periksa koneksi internet, lalu muat ulang halaman ini.</p>
            <a href="{{ request()->fullUrl() }}" class="inline-flex min-h-target-min items-center text-brand-800 underline">Muat ulang halaman</a>
        </main>
    </body>
</html>
