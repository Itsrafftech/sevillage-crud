<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Internal') - Sevillage Puncak</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="int">
    @include('partials.icons')

    <a href="#konten" class="skip-link">Lewati ke konten</a>

    <div class="app-topbar">
        <button type="button" id="sidebarToggle" class="btn btn-ghost btn-icon" aria-expanded="false" aria-controls="sidebarUtama">
            <svg class="icon" aria-hidden="true"><use href="#i-menu"></use></svg>
            <span class="sr-only">Buka menu</span>
        </button>
        <span style="font-weight:800;">Sevillage Puncak</span>
        <span style="width:44px;"></span>
    </div>

    <div class="app">
        <aside class="sidebar" id="sidebarUtama">
            <a href="{{ route('internal.dashboard') }}" class="brand">
                <span class="brand-mark" aria-hidden="true"></span>
                Sevillage Puncak
            </a>

            <nav class="side-nav" aria-label="Navigasi internal">
                <span class="side-label">Menu</span>
                <a href="{{ route('internal.dashboard') }}" @if(request()->routeIs('internal.dashboard')) aria-current="page" @endif>
                    <svg class="icon" aria-hidden="true"><use href="#i-home"></use></svg>
                    Dashboard
                </a>

                @if (in_array(session('peran'), ['fo', 'fin', 'mgr']))
                    <a href="{{ route('internal.reservasi.index') }}" @if(request()->routeIs('internal.reservasi.*')) aria-current="page" @endif>
                        <svg class="icon" aria-hidden="true"><use href="#i-calendar"></use></svg>
                        Reservasi
                    </a>
                @endif

                @if (in_array(session('peran'), ['fo', 'tix', 'mgr']))
                    <a href="{{ route('internal.kalender.index') }}" @if(request()->routeIs('internal.kalender.*')) aria-current="page" @endif>
                        <svg class="icon" aria-hidden="true"><use href="#i-calendar-check"></use></svg>
                        Kalender Glamping
                    </a>
                @endif

                @if (in_array(session('peran'), ['tix', 'fin', 'mgr']))
                    <a href="{{ route('internal.transaksi.index') }}" @if(request()->routeIs('internal.transaksi.*')) aria-current="page" @endif>
                        <svg class="icon" aria-hidden="true"><use href="#i-receipt"></use></svg>
                        Transaksi
                    </a>
                @endif

                <span class="side-label">Lainnya</span>
                <a href="{{ route('publik.beranda') }}">
                    <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
                    Lihat Situs Publik
                </a>
            </nav>

            @php($labelPeran = config('akun.label_peran')[session('peran')] ?? session('peran'))
            <div class="user-box">
                <b>{{ session('nama') }}</b>
                <span class="mono">{{ session('id_karyawan') }}</span>
                <div style="margin-top:4px;">
                    <span class="role-pill">
                        @if (session('nama_departemen') && session('nama_departemen') !== $labelPeran)
                            {{ session('nama_departemen') }} &middot; {{ $labelPeran }}
                        @else
                            {{ $labelPeran }}
                        @endif
                    </span>
                </div>
            </div>

            <div class="logout">
                <form method="POST" action="{{ route('internal.logout') }}">
                    @csrf
                    <button type="submit" class="btn">
                        <svg class="icon" aria-hidden="true"><use href="#i-logout"></use></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <main class="main" id="konten">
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

            @yield('konten')
        </main>
    </div>

    @include('partials.scripts')
</body>
</html>
