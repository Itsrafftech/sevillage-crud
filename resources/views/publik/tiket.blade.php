@extends('layouts.publik')

@section('judul', 'Beli Tiket & Paket')

@section('konten')
    <div class="container section" style="max-width:760px;">
        <div class="section-head">
            <span class="eyebrow">Tiket &amp; Paket</span>
            <h1>Beli Tiket Masuk / Paket Wisata</h1>
        </div>

        <div class="card">
            <form method="POST" action="{{ route('publik.tiket.simpan') }}" id="form-tiket">
                @csrf
                <div class="form-grid">
                    <x-field name="nama" label="Nama" required>
                        <input type="text" id="nama" name="nama" value="{{ old('nama') }}" required
                            @if($errors->has('nama')) aria-invalid="true" aria-describedby="nama-error" @endif>
                    </x-field>

                    <x-field name="no_telepon" label="Nomor Telepon" hint="8-15 digit angka, tanpa spasi/strip." required>
                        <input type="text" id="no_telepon" name="no_telepon" value="{{ old('no_telepon') }}" placeholder="08xxxxxxxxxx" required
                            @if($errors->has('no_telepon')) aria-invalid="true" aria-describedby="no_telepon-error" @endif>
                    </x-field>

                    <x-field name="id_layanan" label="Tiket / Paket" required class="full">
                        <select id="id_layanan" name="id_layanan" required
                            @if($errors->has('id_layanan')) aria-invalid="true" aria-describedby="id_layanan-error" @endif>
                            <option value="">-- Pilih --</option>
                            @foreach ($layananList as $l)
                                <option value="{{ $l->id_layanan }}"
                                    data-weekday="{{ $l->tarif_weekday ?? 0 }}"
                                    data-weekend="{{ $l->tarif_weekend ?? 0 }}"
                                    data-min-pax="{{ $l->min_pax ?? 1 }}"
                                    @selected(old('id_layanan', $layananTerpilih) == $l->id_layanan)>
                                    @if ($l->jenis_layanan === 'Paket')
                                        [{{ $l->jenis_layanan }}] {{ $l->nama_layanan }} (min {{ $l->min_pax }} orang)
                                    @else
                                        {{ $l->nama_layanan }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </x-field>

                    <x-field name="nama_rombongan" label="Nama Rombongan/Instansi" hint="Khusus pembelian Paket. Kosongkan untuk memakai nama pemesan.">
                        <input type="text" id="nama_rombongan" name="nama_rombongan" value="{{ old('nama_rombongan') }}">
                    </x-field>

                    <x-field name="jumlah" label="Jumlah" required>
                        <input type="number" id="jumlah" name="jumlah" min="1" value="{{ old('jumlah', 1) }}" required
                            @if($errors->has('jumlah')) aria-invalid="true" aria-describedby="jumlah-error" @endif>
                    </x-field>

                    <x-field name="tgl_kunjungan" label="Tanggal Kunjungan" required>
                        <input type="date" id="tgl_kunjungan" name="tgl_kunjungan" value="{{ old('tgl_kunjungan') }}" required
                            @if($errors->has('tgl_kunjungan')) aria-invalid="true" aria-describedby="tgl_kunjungan-error" @endif>
                    </x-field>

                    <x-field name="metode_bayar" label="Metode Bayar" required>
                        <select id="metode_bayar" name="metode_bayar" required
                            @if($errors->has('metode_bayar')) aria-invalid="true" aria-describedby="metode_bayar-error" @endif>
                            <option value="Transfer" @selected(old('metode_bayar') == 'Transfer')>Transfer</option>
                            <option value="Debit" @selected(old('metode_bayar') == 'Debit')>Debit</option>
                        </select>
                    </x-field>
                </div>

                <div class="summary-box" id="ringkasan-harga" style="margin-top:var(--s-5); display:none;">
                    <div class="row-between">
                        <span><span id="ringkasan-jumlah">0</span> x <span id="ringkasan-satuan">Rp 0</span></span>
                        <span class="total" id="ringkasan-total">Rp 0</span>
                    </div>
                    <small class="hint" id="ringkasan-catatan"></small>
                </div>

                <div class="form-actions">
                    <a href="{{ route('publik.beranda') }}" class="btn btn-ghost">Batal</a>
                    <button type="submit" class="btn btn-primary">Beli Sekarang</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    (function () {
        var form = document.getElementById("form-tiket");
        if (!form) return;
        var layanan = form.querySelector("#id_layanan");
        var jumlah = form.querySelector("#jumlah");
        var tanggal = form.querySelector("#tgl_kunjungan");
        var box = document.getElementById("ringkasan-harga");
        var elJumlah = document.getElementById("ringkasan-jumlah");
        var elSatuan = document.getElementById("ringkasan-satuan");
        var elTotal = document.getElementById("ringkasan-total");
        var elCatatan = document.getElementById("ringkasan-catatan");

        function format(n) {
            return "Rp " + Number(n).toLocaleString("id-ID");
        }

        function hitung() {
            var opt = layanan.options[layanan.selectedIndex];
            if (!opt || !opt.value || !jumlah.value) {
                box.style.display = "none";
                return;
            }
            var weekday = Number(opt.dataset.weekday || 0);
            var weekend = Number(opt.dataset.weekend || 0);
            var satuan = weekday;
            if (tanggal.value) {
                var hari = new Date(tanggal.value + "T00:00:00").getDay();
                satuan = (hari === 0 || hari === 6) ? weekend : weekday;
            }
            var n = parseInt(jumlah.value, 10) || 0;
            elJumlah.textContent = n;
            elSatuan.textContent = format(satuan);
            elTotal.textContent = format(satuan * n);
            elCatatan.textContent = "Harga akhir dihitung ulang oleh sistem saat transaksi disimpan.";
            box.style.display = "block";
        }

        [layanan, jumlah, tanggal].forEach(function (el) {
            el.addEventListener("change", hitung);
            el.addEventListener("input", hitung);
        });
        hitung();
    })();
    </script>
@endsection
