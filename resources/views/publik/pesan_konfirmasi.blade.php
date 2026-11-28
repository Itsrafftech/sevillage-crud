@extends('layouts.publik')

@section('judul', 'Reservasi Berhasil')

@section('konten')
    <div class="container section" style="max-width:640px;">
        <div class="alert alert-success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#i-check-circle"></use></svg>
            <span>Reservasi berhasil dibuat! Simpan kode dan nomor telepon Anda untuk cek status nanti.</span>
        </div>

        <div class="card">
            <h1 style="font-size:var(--fs-xl);">Detail Reservasi</h1>
            <div class="table-wrap">
                <table class="table">
                    <tbody>
                        <tr><th>Kode Reservasi</th><td class="mono">{{ $idReservasi }}</td></tr>
                        <tr><th>Unit</th><td>{{ $namaLayanan }} #{{ $noUnit }}</td></tr>
                        <tr><th>Check-in</th><td>{{ $tglCheckIn }}</td></tr>
                        <tr><th>Check-out</th><td>{{ $tglCheckOut }}</td></tr>
                        <tr><th>Status</th><td>@include('partials.badge-status', ['status' => 'Dipesan'])</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="form-actions" style="justify-content:flex-start;">
                <a href="{{ route('publik.beranda') }}" class="btn btn-ghost">Kembali ke Beranda</a>
                <a href="{{ route('publik.cek') }}" class="btn btn-primary">Cek Reservasi</a>
            </div>
        </div>
    </div>
@endsection
