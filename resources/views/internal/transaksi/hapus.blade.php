@extends('layouts.internal')

@section('judul', 'Hapus Transaksi')

@section('konten')
    <div class="page-head">
        <div>
            <div class="breadcrumb"><a href="{{ route('internal.transaksi.index') }}">Transaksi</a> / Hapus</div>
            <h1>Hapus Transaksi</h1>
        </div>
    </div>

    <div class="confirm" style="max-width:640px;">
        <h3>
            <svg class="icon" aria-hidden="true" style="vertical-align:-4px;"><use href="#i-alert-triangle"></use></svg>
            Konfirmasi Penghapusan
        </h3>
        <p>Apakah Anda yakin ingin menghapus transaksi berikut? Seluruh tiket dan detail transaksi terkait juga akan terhapus. Tindakan ini tidak dapat dibatalkan.</p>

        <div class="table-wrap" style="background:var(--white);">
            <table class="table">
                <tbody>
                    <tr><th>Kode</th><td class="mono">{{ $transaksi->id_transaksi }}</td></tr>
                    <tr><th>Pelanggan</th><td>{{ $transaksi->nama_pelanggan }}</td></tr>
                    <tr><th>Waktu</th><td><x-tgl :tanggal="$transaksi->waktu_transaksi" :waktu="true" /></td></tr>
                    <tr><th>Kanal</th><td>{{ $transaksi->kanal_pemesanan }}</td></tr>
                    <tr><th>Metode</th><td>{{ $transaksi->metode_bayar }}</td></tr>
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('internal.transaksi.destroy', $transaksi->id_transaksi) }}" style="margin-top:var(--s-4);">
            @csrf
            @method('DELETE')
            <div class="form-actions" style="border-top:none; padding-top:0; justify-content:flex-start;">
                <a href="{{ route('internal.transaksi.index') }}" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-danger">
                    <svg class="icon" aria-hidden="true"><use href="#i-trash"></use></svg>
                    Ya, Hapus
                </button>
            </div>
        </form>
    </div>
@endsection
