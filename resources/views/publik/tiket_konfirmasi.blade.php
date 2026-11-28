@extends('layouts.publik')

@section('judul', 'Pembelian Berhasil')

@section('konten')
    <div class="container section" style="max-width:640px;">
        <div class="alert alert-success" role="status">
            <svg class="icon" aria-hidden="true"><use href="#i-check-circle"></use></svg>
            <span>Pembelian berhasil! Tiket Anda sudah tercatat di sistem.</span>
        </div>

        <div class="card">
            <h1 style="font-size:var(--fs-xl);">Detail Transaksi</h1>
            <div class="table-wrap">
                <table class="table">
                    <tbody>
                        <tr><th>Kode Transaksi</th><td class="mono">{{ $idTransaksi }}</td></tr>
                        <tr><th>Layanan</th><td>{{ $namaLayanan }}</td></tr>
                        <tr><th>Jumlah</th><td class="num">{{ $jumlah }}</td></tr>
                        <tr><th>Total</th><td class="num price">Rp {{ number_format($total, 0, ',', '.') }}</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="form-actions" style="justify-content:flex-start;">
                <a href="{{ route('publik.beranda') }}" class="btn btn-primary">Kembali ke Beranda</a>
            </div>
        </div>
    </div>
@endsection
