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
                            value="{{ $pelangganTerpilih ? ($pelangganTerpilih->nama ?? $pelangganTerpilih->nama_rombongan ?? $pelangganTerpilih->id_pelanggan) : '' }}">
                        <input type="hidden" id="id_pelanggan" name="id_pelanggan" value="{{ old('id_pelanggan') }}">
                        <div class="combobox-list" id="daftar_pelanggan"></div>
                    </div>
                    <script type="application/json" id="data-pelanggan">{!! $pelangganList->map(fn ($p) => ['id' => $p->id_pelanggan, 'label' => ($p->nama ?? $p->nama_rombongan ?? $p->id_pelanggan).' ('.($p->no_telepon ?? '-').')'])->values()->toJson() !!}</script>
                </div>

                <div class="field full mode-panel" id="panel-baru" style="display:none;">
                    <div class="form-grid">
                        <x-field name="pelanggan_baru_nama" label="Nama" required>
                            <input type="text" id="pelanggan_baru_nama" name="pelanggan_baru_nama" value="{{ old('pelanggan_baru_nama') }}">
                        </x-field>
                        <x-field name="pelanggan_baru_telepon" label="Nomor Telepon" hint="8-15 digit angka, tanpa spasi/strip." required>
                            <input type="text" id="pelanggan_baru_telepon" name="pelanggan_baru_telepon" placeholder="08xxxxxxxxxx" value="{{ old('pelanggan_baru_telepon') }}">
                        </x-field>
                        <x-field name="pelanggan_baru_rombongan" label="Nama Rombongan/Instansi" hint="Khusus pembelian Paket. Kosongkan untuk memakai nama pemesan." class="full" id="field-rombongan">
                            <input type="text" id="pelanggan_baru_rombongan" name="pelanggan_baru_rombongan" value="{{ old('pelanggan_baru_rombongan') }}">
                        </x-field>
                    </div>
                </div>

                <x-field name="id_layanan" label="Tiket / Paket" hint="Harga dihitung otomatis dari tarif yang berlaku pada tanggal kunjungan. Paket minimal 20 orang." required>
                    <select id="id_layanan" name="id_layanan" required>
                        <option value="">-- Pilih tiket/paket --</option>
                        @foreach ($layananList as $l)
                            <option value="{{ $l->id_layanan }}" data-jenis="{{ $l->jenis_layanan }}" @selected(old('id_layanan') == $l->id_layanan)>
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
        if (input && hidden && list) {
            var render = function (items) {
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
            };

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
        }

        var layanan = document.getElementById('id_layanan');
        var fieldRombongan = document.getElementById('field-rombongan');
        function syncRombongan() {
            if (!layanan || !fieldRombongan) return;
            var opt = layanan.options[layanan.selectedIndex];
            fieldRombongan.style.display = (opt && opt.dataset.jenis === 'Paket') ? '' : 'none';
        }
        if (layanan) {
            layanan.addEventListener('change', syncRombongan);
            syncRombongan();
        }
    })();
    </script>
@endsection
