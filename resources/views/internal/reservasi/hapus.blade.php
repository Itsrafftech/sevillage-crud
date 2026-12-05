@extends('layouts.internal')

@section('judul', 'Hapus Reservasi')

@section('konten')
    <div class="page-head">
        <div>
            <div class="breadcrumb"><a href="{{ route('internal.reservasi.index') }}">Reservasi</a> / Hapus</div>
            <h1>Hapus Reservasi</h1>
        </div>
    </div>

    <div class="confirm" style="max-width:640px;">
        <h3>
            <svg class="icon" aria-hidden="true" style="vertical-align:-4px;"><use href="#i-alert-triangle"></use></svg>
            Konfirmasi Penghapusan
        </h3>
        <p>Apakah Anda yakin ingin menghapus reservasi berikut? Tindakan ini tidak dapat dibatalkan.</p>

        <div class="table-wrap" style="background:var(--white);">
            <table class="table">
                <tbody>
                    <tr><th>Kode</th><td class="mono">{{ $reservasi->id_reservasi }}</td></tr>
                    <tr><th>Pelanggan</th><td>{{ $reservasi->nama_pelanggan }}</td></tr>
                    <tr><th>Unit</th><td>{{ $reservasi->nama_layanan }} #{{ $reservasi->no_unit }}</td></tr>
                    <tr><th>Check-in</th><td><x-tgl :tanggal="$reservasi->tgl_check_in" /></td></tr>
                    <tr><th>Check-out</th><td><x-tgl :tanggal="$reservasi->tgl_check_out" /></td></tr>
                    <tr><th>Status</th><td>@include('partials.badge-status', ['status' => $reservasi->status_reservasi])</td></tr>
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('internal.reservasi.destroy', $reservasi->id_reservasi) }}" style="margin-top:var(--s-4);">
            @csrf
            @method('DELETE')
            <div class="form-actions" style="border-top:none; padding-top:0; justify-content:flex-start;">
                <a href="{{ route('internal.reservasi.index') }}" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-danger">
                    <svg class="icon" aria-hidden="true"><use href="#i-trash"></use></svg>
                    Ya, Hapus
                </button>
            </div>
        </form>
    </div>
@endsection
