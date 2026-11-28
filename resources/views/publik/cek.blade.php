@extends('layouts.publik')

@section('judul', 'Cek Reservasi')

@section('konten')
    <div class="container section" style="max-width:640px;">
        <div class="section-head">
            <span class="eyebrow">Layanan Tamu</span>
            <h1>Cek Reservasi</h1>
        </div>

        <div class="card">
            <form method="POST" action="{{ route('publik.cek.proses') }}">
                @csrf
                <div class="form-grid">
                    <x-field name="id_reservasi" label="Kode Reservasi" required>
                        <input type="text" id="id_reservasi" name="id_reservasi" value="{{ old('id_reservasi', $reservasi->id_reservasi ?? '') }}" placeholder="Contoh: R-001" required>
                    </x-field>
                    <x-field name="no_telepon" label="Nomor Telepon" required>
                        <input type="text" id="no_telepon" name="no_telepon" value="{{ old('no_telepon', $telepon ?? '') }}" required>
                    </x-field>
                </div>
                <div class="form-actions" style="justify-content:flex-start;">
                    <button type="submit" class="btn btn-primary">
                        <svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg>
                        Cek Reservasi
                    </button>
                </div>
            </form>
        </div>

        @isset($pesanTidakDitemukan)
            <div class="alert alert-error" role="alert">
                <svg class="icon" aria-hidden="true"><use href="#i-alert-triangle"></use></svg>
                <span>{{ $pesanTidakDitemukan }}</span>
            </div>
        @endisset

        @isset($pesanSukses)
            <div class="alert alert-success" role="status">
                <svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg>
                <span>{{ $pesanSukses }}</span>
            </div>
        @endisset

        @isset($pesanError)
            <div class="alert alert-error" role="alert">
                <svg class="icon" aria-hidden="true"><use href="#i-alert-triangle"></use></svg>
                <span>{{ $pesanError }}</span>
            </div>
        @endisset

        @if ($reservasi)
            <div class="card">
                <h2 style="font-size:var(--fs-xl);">Detail Reservasi</h2>
                <div class="table-wrap">
                    <table class="table">
                        <tbody>
                            <tr><th>Kode</th><td class="mono">{{ $reservasi->id_reservasi }}</td></tr>
                            <tr><th>Nama</th><td>{{ $reservasi->nama_pelanggan }}</td></tr>
                            <tr><th>Unit</th><td>{{ $reservasi->nama_layanan }} #{{ $reservasi->no_unit }}</td></tr>
                            <tr><th>Check-in</th><td>{{ $reservasi->tgl_check_in }}</td></tr>
                            <tr><th>Check-out</th><td>{{ $reservasi->tgl_check_out }}</td></tr>
                            <tr><th>Jumlah Tamu</th><td class="num">{{ $reservasi->jumlah_tamu }}</td></tr>
                            <tr><th>Status</th><td>@include('partials.badge-status', ['status' => $reservasi->status_reservasi])</td></tr>
                        </tbody>
                    </table>
                </div>

                @if (in_array($reservasi->status_reservasi, ['Dipesan', 'Dibayar']))
                    <form method="POST" action="{{ route('publik.cek.batal', $reservasi->id_reservasi) }}"
                          onsubmit="return confirm('Yakin ingin membatalkan reservasi ini?');" style="margin-top:var(--s-4);">
                        @csrf
                        <input type="hidden" name="no_telepon" value="{{ $telepon ?? '' }}">
                        <button type="submit" class="btn btn-danger">
                            <svg class="icon" aria-hidden="true"><use href="#i-x"></use></svg>
                            Batalkan Reservasi
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
@endsection
