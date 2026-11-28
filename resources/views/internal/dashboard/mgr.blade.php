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

    <div class="grid grid-4" style="margin-bottom:var(--s-5);">
        <div class="stat">
            <span class="label">Okupansi Unit</span>
            <span class="value">{{ $okupansi }}%</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-percent"></use></svg></span>
        </div>
        <div class="stat">
            <span class="label">Unit Tersedia</span>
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
        </div>
        <div class="stat is-pink">
            <span class="label">Pendapatan Tiket &amp; Paket</span>
            <span class="value">Rp {{ number_format($pendapatanTiketPaket, 0, ',', '.') }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-ticket"></use></svg></span>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <h3>Reservasi per Status</h3>
            <div class="bars">
                @php $maxStatus = $perStatusReservasi->max('jumlah') ?: 1; @endphp
                @foreach ($perStatusReservasi as $s)
                    <div class="bar-row">
                        <span>{{ $s->status_reservasi }}</span>
                        <progress value="{{ $s->jumlah }}" max="{{ $maxStatus }}"></progress>
                        <span class="num">{{ $s->jumlah }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <h3>Unit per Status</h3>
            <div class="bars">
                @php $maxUnit = $perStatusUnit->max('jumlah') ?: 1; @endphp
                @foreach ($perStatusUnit as $u)
                    <div class="bar-row">
                        <span>{{ $u->status_unit }}</span>
                        <progress class="pink" value="{{ $u->jumlah }}" max="{{ $maxUnit }}"></progress>
                        <span class="num">{{ $u->jumlah }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
