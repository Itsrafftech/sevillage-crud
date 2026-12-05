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

                <x-field name="unit" label="Unit" required class="full">
                    <select id="unit" name="unit" required>
                        <option value="">-- Pilih unit --</option>
                        @foreach ($unitList as $u)
                            <option value="{{ $u->id_layanan }}|{{ $u->no_unit }}" @selected($unitTerpilih == $u->id_layanan.'|'.$u->no_unit)>
                                {{ $u->nama_layanan }} #{{ $u->no_unit }} ({{ $u->status_unit }})
                            </option>
                        @endforeach
                    </select>
                </x-field>

                <div class="field full" id="panel-mini-kalender" style="display:none;">
                    <div class="row-between">
                        <label style="margin:0;">Ketersediaan Unit Terpilih</label>
                        <a href="{{ route('internal.kalender.index') }}" target="_blank" class="btn btn-ghost btn-sm">Lihat kalender semua unit</a>
                    </div>
                    <div id="mini-kalender-status-wrap"></div>
                    <div class="kalender-toolbar">
                        <button type="button" class="btn btn-ghost btn-icon btn-sm" id="miniBulanSebelum" aria-label="Bulan sebelumnya">
                            <svg class="icon" aria-hidden="true" style="width:16px;height:16px;transform:rotate(180deg);"><use href="#i-chevron-right"></use></svg>
                        </button>
                        <span class="kalender-bulan" id="miniLabelBulan" style="font-size:var(--fs-sm);">&nbsp;</span>
                        <button type="button" class="btn btn-ghost btn-icon btn-sm" id="miniBulanBerikut" aria-label="Bulan berikutnya">
                            <svg class="icon" aria-hidden="true" style="width:16px;height:16px;"><use href="#i-chevron-right"></use></svg>
                        </button>
                    </div>
                    <div class="kalender-grid mini-kalender" id="miniKalenderGrid">
                        <div class="dow">Min</div><div class="dow">Sen</div><div class="dow">Sel</div>
                        <div class="dow">Rab</div><div class="dow">Kam</div><div class="dow">Jum</div><div class="dow">Sab</div>
                    </div>
                    <p class="hint">Klik tanggal check-in, lalu tanggal check-out. Tanggal berwarna pink muda sudah terisi.</p>
                </div>

                <div id="peringatan-bentrok" class="alert alert-error full" style="display:none; grid-column: 1 / -1;"></div>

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

    <script type="application/json" id="data-kalender-url">{!! json_encode(route('internal.kalender.data')) !!}</script>
    <script type="application/json" id="data-reservasi-saat-ini">{!! json_encode($reservasi->id_reservasi ?? null) !!}</script>
    <script>
    (function () {
        var urlData = JSON.parse(document.getElementById('data-kalender-url').textContent);
        var idReservasiSaatIni = JSON.parse(document.getElementById('data-reservasi-saat-ini').textContent);
        var bulanNama = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        var selectUnit = document.getElementById('unit');
        var panel = document.getElementById('panel-mini-kalender');
        var grid = document.getElementById('miniKalenderGrid');
        var labelBulan = document.getElementById('miniLabelBulan');
        var statusWrap = document.getElementById('mini-kalender-status-wrap');
        var inputCheckIn = document.getElementById('tgl_check_in');
        var inputCheckOut = document.getElementById('tgl_check_out');
        var peringatan = document.getElementById('peringatan-bentrok');

        var bulanTampil = null;
        var tanggalTerisi = [];
        var unitAktif = null;
        var pemilihanAwal = null; // tanggal check-in sementara saat memilih dari kalender

        function formatTanggal(d) {
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }

        function muatUnit() {
            var val = selectUnit.value;
            if (!val) {
                panel.style.display = 'none';
                tanggalTerisi = [];
                unitAktif = null;
                return;
            }
            var parts = val.split('|');
            unitAktif = { idLayanan: parts[0], noUnit: parts[1] };

            var dasar = inputCheckIn.value ? new Date(inputCheckIn.value + 'T00:00:00') : new Date();
            bulanTampil = new Date(dasar.getFullYear(), dasar.getMonth(), 1);
            panel.style.display = '';
            muatBulanUnit();
        }

        function muatBulanUnit() {
            if (!unitAktif) return;
            var kunci = bulanTampil.getFullYear() + '-' + String(bulanTampil.getMonth() + 1).padStart(2, '0');
            labelBulan.textContent = bulanNama[bulanTampil.getMonth()] + ' ' + bulanTampil.getFullYear();

            var urlLengkap = urlData + '?bulan=' + kunci + '&id_layanan=' + encodeURIComponent(unitAktif.idLayanan) + '&no_unit=' + encodeURIComponent(unitAktif.noUnit);
            if (idReservasiSaatIni) urlLengkap += '&kecuali=' + encodeURIComponent(idReservasiSaatIni);

            fetch(urlLengkap)
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    tanggalTerisi = json.tanggalTerisi || [];
                    statusWrap.innerHTML = '';
                    if (json.unit && json.unit.status_unit === 'Perawatan') {
                        statusWrap.innerHTML = '<span class="mini-kalender-status" style="background:var(--blush); color:var(--pink-ink);">Unit ini sedang Perawatan &mdash; tidak dapat dipesan.</span>';
                    }
                    renderMiniGrid();
                    cekBentrok();
                });
        }

        function renderMiniGrid() {
            Array.from(grid.querySelectorAll('.kalender-day')).forEach(function (el) { el.remove(); });

            var tahun = bulanTampil.getFullYear();
            var bulan = bulanTampil.getMonth();
            var jumlahHari = new Date(tahun, bulan + 1, 0).getDate();
            var offset = new Date(tahun, bulan, 1).getDay();

            for (var i = 0; i < offset; i++) {
                var kosong = document.createElement('div');
                kosong.className = 'kalender-day is-blank';
                grid.appendChild(kosong);
            }

            for (var tgl = 1; tgl <= jumlahHari; tgl++) {
                var tanggalObj = new Date(tahun, bulan, tgl);
                var kunciTanggal = formatTanggal(tanggalObj);
                var terisi = tanggalTerisi.indexOf(kunciTanggal) > -1;

                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'kalender-day';
                if (terisi) btn.classList.add('is-terisi');
                if (kunciTanggal === inputCheckIn.value || kunciTanggal === inputCheckOut.value) btn.classList.add('is-dipilih');
                else if (inputCheckIn.value && inputCheckOut.value && kunciTanggal > inputCheckIn.value && kunciTanggal < inputCheckOut.value) btn.classList.add('is-rentang');

                var spanTgl = document.createElement('span');
                spanTgl.className = 'tgl';
                spanTgl.textContent = tgl;
                btn.appendChild(spanTgl);

                btn.addEventListener('click', function (kunci, sudahTerisi) {
                    return function () { pilihTanggal(kunci, sudahTerisi); };
                }(kunciTanggal, terisi));

                grid.appendChild(btn);
            }
        }

        function pilihTanggal(kunci, sudahTerisi) {
            if (!pemilihanAwal || (inputCheckIn.value && inputCheckOut.value)) {
                // Mulai pemilihan baru: set check-in.
                inputCheckIn.value = kunci;
                inputCheckOut.value = '';
                pemilihanAwal = kunci;
            } else if (kunci <= pemilihanAwal) {
                inputCheckIn.value = kunci;
                inputCheckOut.value = '';
                pemilihanAwal = kunci;
            } else {
                inputCheckOut.value = kunci;
            }
            renderMiniGrid();
            cekBentrok();
        }

        function cekBentrok() {
            if (!inputCheckIn.value || !inputCheckOut.value || !unitAktif) {
                peringatan.style.display = 'none';
                return;
            }
            var bentrok = tanggalTerisi.some(function (t) {
                return t >= inputCheckIn.value && t < inputCheckOut.value;
            });
            if (bentrok) {
                peringatan.innerHTML = '<svg class="icon" aria-hidden="true"><use href="#i-alert-triangle"></use></svg><span>Rentang tanggal ini bertabrakan dengan reservasi lain pada unit yang sama. Pilih tanggal lain.</span>';
                peringatan.style.display = 'flex';
            } else {
                peringatan.style.display = 'none';
            }
        }

        document.getElementById('miniBulanSebelum').addEventListener('click', function () {
            bulanTampil = new Date(bulanTampil.getFullYear(), bulanTampil.getMonth() - 1, 1);
            muatBulanUnit();
        });
        document.getElementById('miniBulanBerikut').addEventListener('click', function () {
            bulanTampil = new Date(bulanTampil.getFullYear(), bulanTampil.getMonth() + 1, 1);
            muatBulanUnit();
        });

        selectUnit.addEventListener('change', function () { pemilihanAwal = null; muatUnit(); });
        inputCheckIn.addEventListener('change', function () { pemilihanAwal = inputCheckIn.value || null; renderMiniGrid(); cekBentrok(); });
        inputCheckOut.addEventListener('change', function () { renderMiniGrid(); cekBentrok(); });

        if (selectUnit.value) muatUnit();
    })();
    </script>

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
