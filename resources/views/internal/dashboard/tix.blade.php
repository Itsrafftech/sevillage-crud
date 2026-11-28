@extends('layouts.internal')

@section('judul', 'Dashboard Ticketing')

@section('konten')
    <div class="page-head">
        <div>
            <div class="breadcrumb">Dashboard</div>
            <h1>Dashboard Ticketing Admin</h1>
        </div>
        <a href="{{ route('internal.transaksi.create') }}" class="btn btn-primary">
            <svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg>
            Transaksi Baru
        </a>
    </div>

    <div class="grid grid-2" style="margin-bottom:var(--s-5);">
        <div class="stat">
            <span class="label">Jumlah Transaksi</span>
            <span class="value">{{ $jumlahTransaksi }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-receipt"></use></svg></span>
        </div>
        <div class="stat is-pink">
            <span class="label">Pendapatan Tiket &amp; Paket</span>
            <span class="value">Rp {{ number_format($pendapatan, 0, ',', '.') }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-trending-up"></use></svg></span>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <h3>Transaksi per Kanal Pemesanan</h3>
            <div class="bars">
                @php $maxKanal = $perKanal->max('jumlah') ?: 1; @endphp
                @foreach ($perKanal as $k)
                    <div class="bar-row">
                        <span>{{ $k->kanal_pemesanan }}</span>
                        <progress value="{{ $k->jumlah }}" max="{{ $maxKanal }}"></progress>
                        <span class="num">{{ $k->jumlah }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <h3>Transaksi per Metode Bayar</h3>
            <div class="bars">
                @php $maxMetode = $perMetode->max('jumlah') ?: 1; @endphp
                @foreach ($perMetode as $m)
                    <div class="bar-row">
                        <span>{{ $m->metode_bayar }}</span>
                        <progress class="pink" value="{{ $m->jumlah }}" max="{{ $maxMetode }}"></progress>
                        <span class="num">{{ $m->jumlah }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:var(--s-5);">
        <h3>5 Transaksi Terbaru</h3>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Kode</th><th>Pelanggan</th><th>Waktu</th><th>Kanal</th><th>Metode</th></tr></thead>
                <tbody>
                    @forelse ($terbaru as $t)
                        <tr>
                            <td class="mono">{{ $t->id_transaksi }}</td>
                            <td>{{ $t->nama_pelanggan }}</td>
                            <td>{{ $t->waktu_transaksi }}</td>
                            <td>{{ $t->kanal_pemesanan }}</td>
                            <td>{{ $t->metode_bayar }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">
                            <div class="empty">
                                <svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg>
                                <p>Belum ada transaksi.</p>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
