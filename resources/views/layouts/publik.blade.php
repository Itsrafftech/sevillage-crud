<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Sevillage Puncak')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="pub">
    @include('partials.icons')

    <a href="#konten" class="skip-link">Lewati ke konten</a>

    <header class="site-header">
        <div class="container">
            <a href="{{ route('publik.beranda') }}" class="brand">
                <span class="brand-mark" aria-hidden="true"></span>
                Sevillage Puncak
            </a>

            <button type="button" id="navToggle" class="btn btn-ghost btn-icon nav-toggle" aria-expanded="false" aria-controls="navUtama">
                <svg class="icon" aria-hidden="true"><use href="#i-menu"></use></svg>
                <span class="sr-only">Buka menu</span>
            </button>

            <nav class="nav" id="navUtama" aria-label="Navigasi utama">
                <a href="{{ route('publik.beranda') }}" @if(request()->routeIs('publik.beranda')) aria-current="page" @endif>Beranda</a>
                <a href="{{ route('publik.pesan') }}" @if(request()->routeIs('publik.pesan')) aria-current="page" @endif>Pesan Penginapan</a>
                <a href="{{ route('publik.tiket') }}" @if(request()->routeIs('publik.tiket')) aria-current="page" @endif>Beli Tiket Wisata</a>
                <a href="{{ route('publik.cek') }}" @if(request()->routeIs('publik.cek')) aria-current="page" @endif>Cek Reservasi</a>
                <a href="{{ route('internal.login') }}" @if(request()->routeIs('internal.*')) aria-current="page" @endif>Login Staf</a>
            </nav>
        </div>
    </header>

    <main id="konten">
        @if (session('pesan_sukses') || session('pesan_error') || $errors->any())
            <div class="container" style="padding-top:var(--s-5);">
                @if (session('pesan_sukses'))
                    <div class="alert alert-success" role="status">
                        <svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg>
                        <span>{{ session('pesan_sukses') }}</span>
                    </div>
                @endif
                @if (session('pesan_error'))
                    <div class="alert alert-error" role="alert">
                        <svg class="icon" aria-hidden="true"><use href="#i-alert-triangle"></use></svg>
                        <span>{{ session('pesan_error') }}</span>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-error" role="alert">
                        <svg class="icon" aria-hidden="true"><use href="#i-alert-triangle"></use></svg>
                        <div>
                            <strong>Periksa kembali isian Anda:</strong>
                            <ul>
                                @foreach ($errors->all() as $e)
                                    <li>{{ $e }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        @yield('konten')
    </main>

    <footer class="site-footer">
        <div class="container">
            <h4>Sevillage Puncak</h4>
            <p class="text-sm">Taman wisata alam dengan penginapan, wahana, tiket masuk, dan paket wisata.</p>
            <p class="text-sm" style="margin:0;">&copy; {{ date('Y') }} Sevillage Puncak. Prototipe tugas kuliah KOM220F.</p>
        </div>
    </footer>

    @include('partials.scripts')
</body>
</html>
