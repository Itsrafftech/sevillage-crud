@extends('layouts.internal')

@section('judul', 'Dashboard Finance')

@section('konten')
    <div class="page-head">
        <div>
            <div class="breadcrumb">Dashboard</div>
            <h1>Dashboard Finance</h1>
        </div>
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
        <div class="stat is-pink">
            <span class="label">Total Pendapatan</span>
            <span class="value">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-trending-up"></use></svg></span>
        </div>
        <div class="stat">
            <span class="label">Jumlah Transaksi</span>
            <span class="value">{{ $jumlahTransaksi }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-receipt"></use></svg></span>
        </div>
        <div class="stat">
            <span class="label">Reservasi Dibayar</span>
            <span class="value">{{ $reservasiDibayar }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-check-circle"></use></svg></span>
        </div>
        <div class="stat is-warn">
            <span class="label">Reservasi Dipesan</span>
            <span class="value">{{ $reservasiDipesan }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-wallet"></use></svg></span>
        </div>
    </div>

    <div class="card" style="margin-bottom:var(--s-5);">
        <h3>Transaksi per Metode Bayar</h3>
        <div class="bars">
            @php
                $maxMetode = $perMetode->max('jumlah') ?: 1;
                $totalMetode = $perMetode->sum('jumlah');
            @endphp
            @foreach ($perMetode as $m)
                <div class="bar-row">
                    <span>{{ $m->metode_bayar }}</span>
                    <progress value="{{ $m->jumlah }}" max="{{ $maxMetode }}"></progress>
                    <span class="num">{{ $m->jumlah }} <small class="pct">({{ $totalMetode > 0 ? round($m->jumlah / $totalMetode * 100) : 0 }}%)</small></span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card" style="margin-bottom:var(--s-5);">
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

    <div class="card">
        <h3>Reservasi Berstatus Dipesan</h3>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Kode</th><th>Pelanggan</th><th>Unit</th><th>Check-in</th><th>Check-out</th><th class="actions">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($menungguBayar as $r)
                        <tr>
                            <td class="mono">{{ $r->id_reservasi }}</td>
                            <td>{{ $r->nama_pelanggan }}</td>
                            <td>{{ $r->nama_layanan }} #{{ $r->no_unit }}</td>
                            <td><x-tgl :tanggal="$r->tgl_check_in" /></td>
                            <td><x-tgl :tanggal="$r->tgl_check_out" /></td>
                            <td class="actions">
                                <a href="{{ route('internal.reservasi.konfirmasi_bayar', $r->id_reservasi) }}" class="btn btn-outline btn-sm">Tandai Dibayar</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">
                            <div class="empty">
                                <svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg>
                                <p>Tidak ada reservasi yang menunggu pembayaran.</p>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
