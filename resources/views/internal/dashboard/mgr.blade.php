@extends('layouts.internal')

@section('judul', 'Dashboard Manajer')

@section('konten')
    <div class="page-head">
        <div>
            <div class="breadcrumb">Dashboard</div>
            <h1>Dashboard Manajer</h1>
        </div>
        <span class="chip">
            <svg class="icon" aria-hidden="true" style="width:14px;height:14px;"><use href="#i-shield"></use></svg>
            Tampilan hanya baca
        </span>
    </div>

    @php
        $hariIni = \Carbon\Carbon::today();
        $presetHariIni = ['dari' => $hariIni->toDateString(), 'sampai' => $hariIni->toDateString()];
        $preset7Hari = ['dari' => $hariIni->copy()->subDays(6)->toDateString(), 'sampai' => $hariIni->toDateString()];
        $presetBulanIni = ['dari' => $hariIni->copy()->startOfMonth()->toDateString(), 'sampai' => $hariIni->copy()->endOfMonth()->toDateString()];
    @endphp

    <div class="card" style="margin-bottom:var(--s-4);">
        <form method="GET" action="{{ route('internal.dashboard') }}">
            <div class="form-grid" style="margin-bottom:var(--s-3);">
                <x-field name="dari" label="Dari Tanggal">
                    <input type="date" id="dari" name="dari" value="{{ request('dari') }}">
                </x-field>
                <x-field name="sampai" label="Sampai Tanggal">
                    <input type="date" id="sampai" name="sampai" value="{{ request('sampai') }}">
                </x-field>
            </div>
            <div class="row-between">
                <div class="row">
                    <a href="{{ route('internal.dashboard', $presetHariIni) }}" class="btn btn-ghost btn-sm">Hari ini</a>
                    <a href="{{ route('internal.dashboard', $preset7Hari) }}" class="btn btn-ghost btn-sm">7 hari terakhir</a>
                    <a href="{{ route('internal.dashboard', $presetBulanIni) }}" class="btn btn-ghost btn-sm">Bulan ini</a>
                    <a href="{{ route('internal.dashboard') }}" class="btn btn-ghost btn-sm">Semua waktu</a>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
            </div>
        </form>
    </div>

    @if ($periode['error'])
        <div class="alert alert-error">{{ $periode['error'] }}</div>
    @endif

    <p class="text-muted" style="margin-top:0; margin-bottom:var(--s-4); font-weight:600;">{{ $periode['label'] }}</p>

    <div class="grid grid-4" style="margin-bottom:var(--s-5);">
        <div class="stat">
            <span class="label">Okupansi Unit</span>
            <span class="value">{{ $okupansi }}%</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-percent"></use></svg></span>
        </div>
        <div class="stat">
            <span class="label">Unit Tersedia <small class="text-muted">(saat ini)</small></span>
            <span class="value">{{ $unitTersedia }} / {{ $totalUnit }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-home"></use></svg></span>
        </div>
        <div class="stat">
            <span class="label">Total Reservasi</span>
            <span class="value">{{ $totalReservasi }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-calendar"></use></svg></span>
        </div>
        <div class="stat is-pink">
            <span class="label">Pendapatan Penginapan</span>
            <span class="value">Rp {{ number_format($pendapatanPenginapan, 0, ',', '.') }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-bed"></use></svg></span>
            @if ($bandingPenginapan)
                <span class="delta {{ $bandingPenginapan['arah'] === 'naik' ? 'is-up' : ($bandingPenginapan['arah'] === 'turun' ? 'is-down' : '') }}">
                    @if ($bandingPenginapan['baru'])
                        Baru dibanding periode sebelumnya
                    @elseif ($bandingPenginapan['persen'] === null)
                        Tetap dibanding periode sebelumnya
                    @else
                        {{ $bandingPenginapan['arah'] === 'naik' ? '▲' : ($bandingPenginapan['arah'] === 'turun' ? '▼' : '') }}
                        {{ number_format($bandingPenginapan['persen'], 1, ',', '.') }}% dibanding periode sebelumnya
                    @endif
                </span>
            @endif
        </div>
        <div class="stat is-pink">
            <span class="label">Pendapatan Tiket &amp; Paket</span>
            <span class="value">Rp {{ number_format($pendapatanTiketPaket, 0, ',', '.') }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-ticket"></use></svg></span>
            @if ($bandingTiketPaket)
                <span class="delta {{ $bandingTiketPaket['arah'] === 'naik' ? 'is-up' : ($bandingTiketPaket['arah'] === 'turun' ? 'is-down' : '') }}">
                    @if ($bandingTiketPaket['baru'])
                        Baru dibanding periode sebelumnya
                    @elseif ($bandingTiketPaket['persen'] === null)
                        Tetap dibanding periode sebelumnya
                    @else
                        {{ $bandingTiketPaket['arah'] === 'naik' ? '▲' : ($bandingTiketPaket['arah'] === 'turun' ? '▼' : '') }}
                        {{ number_format($bandingTiketPaket['persen'], 1, ',', '.') }}% dibanding periode sebelumnya
                    @endif
                </span>
            @endif
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <h3>Reservasi per Status</h3>
            <div class="bars">
                @php
                    $maxStatus = $perStatusReservasi->max('jumlah') ?: 1;
                    $totalStatus = $perStatusReservasi->sum('jumlah');
                @endphp
                @foreach ($perStatusReservasi as $s)
                    <div class="bar-row">
                        <span>{{ $s->status_reservasi }}</span>
                        <progress value="{{ $s->jumlah }}" max="{{ $maxStatus }}"></progress>
                        <span class="num">{{ $s->jumlah }} <small class="pct">({{ $totalStatus > 0 ? round($s->jumlah / $totalStatus * 100) : 0 }}%)</small></span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <h3>Unit per Status</h3>
            <div class="bars">
                @php
                    $maxUnit = $perStatusUnit->max('jumlah') ?: 1;
                    $totalUnitStatus = $perStatusUnit->sum('jumlah');
                @endphp
                @foreach ($perStatusUnit as $u)
                    <div class="bar-row">
                        <span>{{ $u->status_unit }}</span>
                        <progress value="{{ $u->jumlah }}" max="{{ $maxUnit }}"></progress>
                        <span class="num">{{ $u->jumlah }} <small class="pct">({{ $totalUnitStatus > 0 ? round($u->jumlah / $totalUnitStatus * 100) : 0 }}%)</small></span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:var(--s-5);">
        <h3>Pendapatan per Jenis Tiket/Layanan</h3>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nama Layanan</th><th class="num">Jumlah Terjual</th><th class="num">Total Rupiah</th></tr></thead>
                <tbody>
                    @forelse ($pendapatanPerLayanan as $pl)
                        <tr>
                            <td>{{ $pl->nama_layanan }}</td>
                            <td class="num">{{ $pl->jumlah_terjual }}</td>
                            <td class="num">Rp {{ number_format($pl->total_rupiah, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">
                            <div class="empty">
                                <svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg>
                                <p>Belum ada transaksi pada periode ini.</p>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="margin-top:var(--s-5);">
        <h3>Jumlah Pengunjung per Wahana</h3>
        <p class="hint" style="margin-top:0;">Dihitung dari tiket wahana yang terjual langsung (bukan lewat tiket terusan), berdasarkan tanggal kunjungan.</p>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nama Wahana</th><th class="num">Jumlah Pengunjung</th></tr></thead>
                <tbody>
                    @forelse ($pengunjungPerWahana as $w)
                        <tr>
                            <td>{{ $w->nama_layanan }}</td>
                            <td class="num">{{ $w->jumlah_pengunjung }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2">
                            <div class="empty">
                                <svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg>
                                <p>Belum ada tiket wahana pada periode ini.</p>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
