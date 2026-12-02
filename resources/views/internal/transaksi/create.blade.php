@extends('layouts.internal')

@section('judul', 'Transaksi Baru')

@section('konten')
    <div class="page-head">
        <div>
            <div class="breadcrumb"><a href="{{ route('internal.transaksi.index') }}">Transaksi</a> / Tambah</div>
            <h1>Transaksi Baru</h1>
        </div>
    </div>

    <div class="card" style="max-width:680px;">
        <form method="POST" action="{{ route('internal.transaksi.store') }}" id="form-transaksi-baru">
            @csrf

            <div class="form-grid">
                <div class="field full">
                    <label>Petugas</label>
                    <input type="text" value="{{ session('nama') }} ({{ session('id_karyawan') }})" readonly disabled>
                </div>

                <x-field name="id_pelanggan" label="Pelanggan" required>
                    <select id="id_pelanggan" name="id_pelanggan" required>
                        <option value="">-- Pilih pelanggan --</option>
                        @foreach ($pelangganList as $p)
                            <option value="{{ $p->id_pelanggan }}" @selected(old('id_pelanggan') == $p->id_pelanggan)>
                                {{ $p->nama ?? ($p->nama_rombongan ?? $p->id_pelanggan) }}
                            </option>
                        @endforeach
                    </select>
                </x-field>

                <x-field name="id_layanan" label="Tiket / Paket" hint="Harga dihitung otomatis dari tarif yang berlaku pada tanggal kunjungan. Paket minimal 20 orang." required>
                    <select id="id_layanan" name="id_layanan" required>
                        <option value="">-- Pilih tiket/paket --</option>
                        @foreach ($layananList as $l)
                            <option value="{{ $l->id_layanan }}" @selected(old('id_layanan') == $l->id_layanan)>
                                @if ($l->jenis_layanan === 'Paket')
                                    [{{ $l->jenis_layanan }}] {{ $l->nama_layanan }}
                                @else
                                    {{ $l->nama_layanan }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                </x-field>

                <x-field name="jumlah" label="Jumlah" required>
                    <input type="number" id="jumlah" name="jumlah" min="1" value="{{ old('jumlah', 1) }}" required>
                </x-field>

                <x-field name="tgl_kunjungan" label="Tanggal Kunjungan" required>
                    <input type="date" id="tgl_kunjungan" name="tgl_kunjungan" value="{{ old('tgl_kunjungan') }}" required>
                </x-field>

                <x-field name="metode_bayar" label="Metode Bayar" required>
                    <select id="metode_bayar" name="metode_bayar" required>
                        @foreach ($metodeList as $m)
                            <option value="{{ $m }}" @selected(old('metode_bayar') == $m)>{{ $m }}</option>
                        @endforeach
                    </select>
                </x-field>

                <x-field name="kanal_pemesanan" label="Kanal Pemesanan" required>
                    <select id="kanal_pemesanan" name="kanal_pemesanan" required>
                        @foreach ($kanalList as $k)
                            <option value="{{ $k }}" @selected(old('kanal_pemesanan') == $k)>{{ $k }}</option>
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
