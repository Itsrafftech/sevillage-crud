@extends('layouts.internal')

@section('judul', 'Dashboard Front Office')

@section('konten')
    <div class="page-head">
        <div>
            <div class="breadcrumb">Dashboard</div>
            <h1>Dashboard Front Office</h1>
        </div>
    </div>

    <div class="grid grid-4" style="margin-bottom:var(--s-5);">
        <div class="stat is-warn">
            <span class="label">Menunggu Pembayaran</span>
            <span class="value">{{ $menungguBayar }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-wallet"></use></svg></span>
        </div>
        <div class="stat">
            <span class="label">Dibayar, Belum Check-in</span>
            <span class="value">{{ $dibayarBelumCheckin }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-calendar-check"></use></svg></span>
        </div>
        <div class="stat">
            <span class="label">Sedang Menginap</span>
            <span class="value">{{ $sedangMenginap }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-moon"></use></svg></span>
        </div>
        <div class="stat is-pink">
            <span class="label">Unit Perawatan</span>
            <span class="value">{{ $unitPerawatan }}</span>
            <span class="stat-icon"><svg class="icon" aria-hidden="true"><use href="#i-wrench"></use></svg></span>
        </div>
    </div>

    <div class="card">
        <h3>Perlu Ditindaklanjuti</h3>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Unit</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Status</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($perluDitindaklanjuti as $r)
                        <tr>
                            <td class="mono">{{ $r->id_reservasi }}</td>
                            <td>{{ $r->nama_pelanggan }}</td>
                            <td>{{ $r->nama_layanan }} #{{ $r->no_unit }}</td>
                            <td><x-tgl :tanggal="$r->tgl_check_in" /></td>
                            <td><x-tgl :tanggal="$r->tgl_check_out" /></td>
                            <td>@include('partials.badge-status', ['status' => $r->status_reservasi])</td>
                            <td class="actions">
                                <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('internal.reservasi.edit', $r->id_reservasi) }}" aria-label="Ubah reservasi {{ $r->id_reservasi }}">
                                    <svg class="icon" aria-hidden="true"><use href="#i-pencil"></use></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">
                            <div class="empty">
                                <svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg>
                                <p>Tidak ada reservasi yang perlu ditindaklanjuti.</p>
                            </div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
