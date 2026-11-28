<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Staf - Sevillage Puncak</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    @include('partials.icons')

    <a href="#konten-login" class="skip-link">Lewati ke konten</a>

    <div class="auth">
        <div class="auth-art">
            <span class="row" style="font-weight:800; font-size:var(--fs-lg); margin-bottom:var(--s-6);">
                <span class="brand-mark" aria-hidden="true"></span>
                Sevillage Puncak
            </span>
            <h2>Kelola reservasi &amp; transaksi dengan tenang.</h2>
            <p style="max-width:40ch;">Satu portal untuk tim Front Office, Ticketing, Finance, dan Manajer memantau operasional taman wisata.</p>
        </div>

        <div class="auth-form" id="konten-login">
            <div class="card">
                <a href="{{ route('publik.beranda') }}" class="brand" style="margin-bottom:var(--s-5);">
                    <span class="brand-mark" aria-hidden="true"></span>
                    Sevillage Puncak
                </a>

                <h1 style="font-size:var(--fs-xl);">Login Staf Internal</h1>
                <p class="text-muted text-sm">Masuk menggunakan ID Karyawan dan password untuk mengakses halaman internal.</p>

                @if (session('pesan_error'))
                    <div class="alert alert-error" role="alert">
                        <svg class="icon" aria-hidden="true"><use href="#i-alert-triangle"></use></svg>
                        <span>{{ session('pesan_error') }}</span>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-error" role="alert">
                        <svg class="icon" aria-hidden="true"><use href="#i-alert-triangle"></use></svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('internal.login.proses') }}" class="stack">
                    @csrf
                    <x-field name="id_karyawan" label="ID Karyawan" required>
                        <input type="text" id="id_karyawan" name="id_karyawan" value="{{ old('id_karyawan') }}" placeholder="Contoh: K-008" required autofocus>
                    </x-field>
                    <x-field name="password" label="Password" required>
                        <input type="password" id="password" name="password" required>
                    </x-field>
                    <button type="submit" class="btn btn-primary btn-block">
                        Masuk
                        <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
                    </button>
                </form>

                <hr style="border:none; border-top:1px solid var(--line); margin:var(--s-5) 0;">

                <h3 style="font-size:var(--fs-sm); text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">
                    Akun Demo <span class="text-sm" style="text-transform:none; letter-spacing:0;">(password: {{ $passwordDemo }})</span>
                </h3>
                <div class="demo-accounts" style="margin-top:var(--s-3);">
                    @foreach ($akunDemo as $akun)
                        <form method="POST" action="{{ route('internal.login.proses') }}">
                            @csrf
                            <input type="hidden" name="id_karyawan" value="{{ $akun['id_karyawan'] }}">
                            <input type="hidden" name="password" value="{{ $passwordDemo }}">
                            <button type="submit" class="btn btn-outline btn-sm btn-block" style="justify-content:space-between;">
                                <span>{{ $akun['id_karyawan'] }}</span>
                                <span>{{ $akun['label_peran'] }}</span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @include('partials.scripts')
</body>
</html>
