@extends('layouts.internal')

@section('judul', $reservasi ? 'Ubah Reservasi' : 'Tambah Reservasi')

@section('konten')
    @php
        $unitTerpilih = $reservasi ? ($reservasi->id_layanan.'|'.$reservasi->no_unit) : old('unit');

        // Status yang boleh dipilih saat ubah mengikuti aturan transisi trigger database.
        // Status "Dibayar" hanya dicapai lewat tombol Finance "Tandai Dibayar".
        $transisi = [
            'Dipesan' => ['Dipesan', 'Dibatalkan'],
            'Dibayar' => ['Dibayar', 'Check-in', 'Dibatalkan'],
            'Check-in' => ['Check-in', 'Selesai'],
            'Selesai' => ['Selesai'],
            'Dibatalkan' => ['Dibatalkan'],
        ];
        $opsiStatus = $reservasi ? ($transisi[$reservasi->status_reservasi] ?? [$reservasi->status_reservasi]) : [];
    @endphp

    <div class="page-head">
        <div>
            <div class="breadcrumb"><a href="{{ route('internal.reservasi.index') }}">Reservasi</a> / {{ $reservasi ? 'Ubah' : 'Tambah' }}</div>
            <h1>{{ $reservasi ? 'Ubah Reservasi '.$reservasi->id_reservasi : 'Tambah Reservasi' }}</h1>
        </div>
    </div>

    <div class="card" style="max-width:760px;">
        <form method="POST" action="{{ $reservasi ? route('internal.reservasi.update', $reservasi->id_reservasi) : route('internal.reservasi.store') }}">
            @csrf
            @if ($reservasi) @method('PUT') @endif

            <div class="form-grid">
                <div class="field">
                    <label>Kode Reservasi</label>
                    <input type="text" value="{{ $reservasi ? $reservasi->id_reservasi : $idBaru }}" readonly disabled>
                </div>

                <div class="field">
                    <label>Petugas</label>
                    <input type="text" value="{{ session('nama') }} ({{ session('id_karyawan') }})" readonly disabled>
                </div>

                <x-field name="id_pelanggan" label="Pelanggan" required>
                    <select id="id_pelanggan" name="id_pelanggan" required>
                        <option value="">-- Pilih pelanggan --</option>
                        @foreach ($pelangganList as $p)
                            <option value="{{ $p->id_pelanggan }}" @selected(old('id_pelanggan', $reservasi->id_pelanggan ?? null) == $p->id_pelanggan)>
                                {{ $p->nama }} ({{ $p->no_telepon }})
                            </option>
                        @endforeach
                    </select>
                </x-field>

                <x-field name="unit" label="Unit" required>
                    <select id="unit" name="unit" required>
                        <option value="">-- Pilih unit --</option>
                        @foreach ($unitList as $u)
                            <option value="{{ $u->id_layanan }}|{{ $u->no_unit }}" @selected($unitTerpilih == $u->id_layanan.'|'.$u->no_unit)>
                                {{ $u->nama_layanan }} #{{ $u->no_unit }} ({{ $u->status_unit }})
                            </option>
                        @endforeach
                    </select>
                </x-field>

                <x-field name="tgl_check_in" label="Tanggal Check-in" required>
                    <input type="date" id="tgl_check_in" name="tgl_check_in" value="{{ old('tgl_check_in', $reservasi->tgl_check_in ?? '') }}" required>
                </x-field>

                <x-field name="tgl_check_out" label="Tanggal Check-out" required>
                    <input type="date" id="tgl_check_out" name="tgl_check_out" value="{{ old('tgl_check_out', $reservasi->tgl_check_out ?? '') }}" required>
                </x-field>

                <x-field name="jumlah_tamu" label="Jumlah Tamu" required>
                    <input type="number" id="jumlah_tamu" name="jumlah_tamu" min="1" value="{{ old('jumlah_tamu', $reservasi->jumlah_tamu ?? 1) }}" required>
                </x-field>

                <x-field name="jenis_kendaraan" label="Jenis Kendaraan" hint="Mobil / Motor / Bus (opsional)">
                    <input type="text" id="jenis_kendaraan" name="jenis_kendaraan" value="{{ old('jenis_kendaraan', $reservasi->jenis_kendaraan ?? '') }}">
                </x-field>

                <x-field name="kanal_pemesanan" label="Kanal Pemesanan" required>
                    <select id="kanal_pemesanan" name="kanal_pemesanan" required>
                        @foreach ($kanalList as $k)
                            <option value="{{ $k }}" @selected(old('kanal_pemesanan', $reservasi->kanal_pemesanan ?? 'WhatsApp') == $k)>{{ $k }}</option>
                        @endforeach
                    </select>
                </x-field>

                @if ($reservasi)
                    <x-field name="status_reservasi" label="Status" required>
                        <select id="status_reservasi" name="status_reservasi" required>
                            @foreach ($opsiStatus as $s)
                                <option value="{{ $s }}" @selected(old('status_reservasi', $reservasi->status_reservasi) == $s)>{{ $s }}</option>
                            @endforeach
                        </select>
                    </x-field>
                @else
                    <div class="field">
                        <label>Status</label>
                        <input type="text" value="Dipesan" readonly disabled>
                    </div>
                @endif
            </div>

            <div class="form-actions">
                <a href="{{ route('internal.reservasi.index') }}" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
@endsection
