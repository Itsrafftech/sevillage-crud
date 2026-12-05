@extends('layouts.internal')

@section('judul', 'Tandai Dibayar')

@section('konten')
    <div class="page-head">
        <div>
            <div class="breadcrumb"><a href="{{ route('internal.dashboard') }}">Dashboard</a> / Tandai Dibayar</div>
            <h1>Tandai Dibayar</h1>
        </div>
    </div>

    <div class="card" style="max-width:640px;">
        <h3>
            <svg class="icon" aria-hidden="true" style="vertical-align:-4px;"><use href="#i-wallet"></use></svg>
            Konfirmasi Pembayaran
        </h3>
        <p>Pilih metode bayar untuk reservasi berikut sebelum menandainya Dibayar.</p>

        <div class="table-wrap" style="background:var(--white);">
            <table class="table">
                <tbody>
                    <tr><th>Kode</th><td class="mono">{{ $reservasi->id_reservasi }}</td></tr>
                    <tr><th>Pelanggan</th><td>{{ $reservasi->nama_pelanggan }}</td></tr>
                    <tr><th>Unit</th><td>{{ $reservasi->nama_layanan }} #{{ $reservasi->no_unit }}</td></tr>
                    <tr><th>Check-in</th><td><x-tgl :tanggal="$reservasi->tgl_check_in" /></td></tr>
                    <tr><th>Check-out</th><td><x-tgl :tanggal="$reservasi->tgl_check_out" /></td></tr>
                    <tr><th>Malam</th><td>{{ $reservasi->lama_menginap }}</td></tr>
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('internal.reservasi.bayar', $reservasi->id_reservasi) }}" style="margin-top:var(--s-4);">
            @csrf

            <x-field name="metode_bayar" label="Metode Bayar" required>
                <select id="metode_bayar" name="metode_bayar" required>
                    <option value="">-- Pilih metode bayar --</option>
                    @foreach ($metodeList as $m)
                        <option value="{{ $m }}" @selected(old('metode_bayar') == $m)>{{ $m }}</option>
                    @endforeach
                </select>
            </x-field>

            <div class="form-actions" style="border-top:none; padding-top:0; justify-content:flex-start;">
                <a href="{{ route('internal.dashboard') }}" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-primary">Tandai Dibayar</button>
            </div>
        </form>
    </div>
@endsection
