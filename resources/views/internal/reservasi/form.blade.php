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

                @if ($reservasi)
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
                @else
                    @php
                        $idPelangganLama = old('id_pelanggan');
                        $pelangganTerpilih = $idPelangganLama ? $pelangganList->firstWhere('id_pelanggan', $idPelangganLama) : null;
                    @endphp

                    <div class="field full">
                        <label>Pelanggan <span class="req">*</span></label>
                        <div class="mode-switch">
                            <label>
                                <input type="radio" name="mode_pelanggan" value="lama" {{ old('mode_pelanggan', 'lama') === 'lama' ? 'checked' : '' }}>
                                <span>Pelanggan Terdaftar</span>
                            </label>
                            <label>
                                <input type="radio" name="mode_pelanggan" value="baru" {{ old('mode_pelanggan') === 'baru' ? 'checked' : '' }}>
                                <span>Pelanggan Baru</span>
                            </label>
                        </div>
                    </div>

                    <div class="field full mode-panel" id="panel-lama">
                        <label for="cari_pelanggan">Cari Pelanggan</label>
                        <div class="combobox">
                            <input type="text" id="cari_pelanggan" autocomplete="off" placeholder="Ketik nama atau no. telepon..."
                                value="{{ $pelangganTerpilih ? $pelangganTerpilih->nama.' ('.$pelangganTerpilih->no_telepon.')' : '' }}">
                            <input type="hidden" id="id_pelanggan" name="id_pelanggan" value="{{ old('id_pelanggan') }}">
                            <div class="combobox-list" id="daftar_pelanggan"></div>
                        </div>
                        <script type="application/json" id="data-pelanggan">{!! $pelangganList->map(fn ($p) => ['id' => $p->id_pelanggan, 'label' => $p->nama.' ('.$p->no_telepon.')'])->values()->toJson() !!}</script>
                    </div>

                    <div class="field full mode-panel" id="panel-baru" style="display:none;">
                        <div class="form-grid">
                            <x-field name="pelanggan_baru_nama" label="Nama" required>
                                <input type="text" id="pelanggan_baru_nama" name="pelanggan_baru_nama" value="{{ old('pelanggan_baru_nama') }}">
                            </x-field>
                            <x-field name="pelanggan_baru_telepon" label="Nomor Telepon" hint="8-15 digit angka, tanpa spasi/strip." required>
                                <input type="text" id="pelanggan_baru_telepon" name="pelanggan_baru_telepon" placeholder="08xxxxxxxxxx" value="{{ old('pelanggan_baru_telepon') }}">
                            </x-field>
                            <x-field name="pelanggan_baru_alamat" label="Alamat" class="full">
                                <input type="text" id="pelanggan_baru_alamat" name="pelanggan_baru_alamat" value="{{ old('pelanggan_baru_alamat') }}">
                            </x-field>
                        </div>
                    </div>
                @endif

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

    @unless ($reservasi)
        <script>
        (function () {
            var radios = document.querySelectorAll('input[name="mode_pelanggan"]');
            var panels = { lama: document.getElementById('panel-lama'), baru: document.getElementById('panel-baru') };
            function syncMode() {
                radios.forEach(function (r) {
                    if (panels[r.value]) panels[r.value].style.display = r.checked ? '' : 'none';
                });
            }
            radios.forEach(function (r) { r.addEventListener('change', syncMode); });
            syncMode();

            var dataEl = document.getElementById('data-pelanggan');
            var data = dataEl ? JSON.parse(dataEl.textContent) : [];
            var input = document.getElementById('cari_pelanggan');
            var hidden = document.getElementById('id_pelanggan');
            var list = document.getElementById('daftar_pelanggan');
            if (!input || !hidden || !list) return;

            function render(items) {
                list.innerHTML = '';
                if (!items.length) {
                    list.innerHTML = '<div class="combobox-empty">Tidak ditemukan.</div>';
                } else {
                    items.slice(0, 20).forEach(function (p) {
                        var div = document.createElement('div');
                        div.className = 'combobox-item';
                        div.textContent = p.label;
                        div.addEventListener('mousedown', function (e) {
                            e.preventDefault();
                            input.value = p.label;
                            hidden.value = p.id;
                            list.classList.remove('is-open');
                        });
                        list.appendChild(div);
                    });
                }
                list.classList.add('is-open');
            }

            input.addEventListener('input', function () {
                hidden.value = '';
                var kata = input.value.toLowerCase();
                if (!kata) { list.classList.remove('is-open'); return; }
                render(data.filter(function (p) { return p.label.toLowerCase().indexOf(kata) > -1; }));
            });
            input.addEventListener('focus', function () {
                if (input.value) input.dispatchEvent(new Event('input'));
            });
            document.addEventListener('click', function (e) {
                if (!list.contains(e.target) && e.target !== input) list.classList.remove('is-open');
            });
        })();
        </script>
    @endunless
@endsection
