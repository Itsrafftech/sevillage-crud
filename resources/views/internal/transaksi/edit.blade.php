@extends('layouts.internal')

@section('judul', 'Ubah Transaksi')

@section('konten')
    <div class="page-head">
        <div>
            <div class="breadcrumb"><a href="{{ route('internal.transaksi.index') }}">Transaksi</a> / Ubah</div>
            <h1>Ubah Transaksi {{ $transaksi->id_transaksi }}</h1>
        </div>
    </div>

    <div class="card" style="margin-bottom:var(--s-5);">
        <h3>Item Transaksi (tidak dapat diubah di sini)</h3>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Layanan</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead>
                <tbody>
                    @foreach ($items as $i)
                        <tr>
                            <td>{{ $i->nama_layanan }}</td>
                            <td class="num">{{ $i->jumlah }}</td>
                            <td class="num">Rp {{ number_format($i->harga_satuan, 0, ',', '.') }}</td>
                            <td class="num">Rp {{ number_format($i->jumlah * $i->harga_satuan, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <small class="hint" style="display:block; margin-top:var(--s-3);">Catatan: hapus transaksi ini lalu buat ulang bila item/jumlah/tanggal salah.</small>
    </div>

    <div class="card" style="max-width:640px;">
        <form method="POST" action="{{ route('internal.transaksi.update', $transaksi->id_transaksi) }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <x-field name="id_pelanggan" label="Pelanggan" required>
                    <select id="id_pelanggan" name="id_pelanggan" required>
                        @foreach ($pelangganList as $p)
                            <option value="{{ $p->id_pelanggan }}" @selected(old('id_pelanggan', $transaksi->id_pelanggan) == $p->id_pelanggan)>
                                {{ $p->nama }}
                            </option>
                        @endforeach
                    </select>
                </x-field>

                <x-field name="metode_bayar" label="Metode Bayar" required>
                    <select id="metode_bayar" name="metode_bayar" required>
                        @foreach ($metodeList as $m)
                            <option value="{{ $m }}" @selected(old('metode_bayar', $transaksi->metode_bayar) == $m)>{{ $m }}</option>
                        @endforeach
                    </select>
                </x-field>

                <x-field name="kanal_pemesanan" label="Kanal Pemesanan" required>
                    <select id="kanal_pemesanan" name="kanal_pemesanan" required>
                        @foreach (['Loket', 'WhatsApp', 'Tiket.com'] as $k)
                            <option value="{{ $k }}" @selected(old('kanal_pemesanan', $transaksi->kanal_pemesanan) == $k)>{{ $k }}</option>
                        @endforeach
                    </select>
                </x-field>
            </div>

            <div class="form-actions">
                <a href="{{ route('internal.transaksi.index') }}" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
@endsection
