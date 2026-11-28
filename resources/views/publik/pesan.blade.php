@extends('layouts.publik')

@section('judul', 'Pesan Penginapan')

@section('konten')
    <div class="container section" style="max-width:760px;">
        <div class="section-head">
            <span class="eyebrow">Reservasi</span>
            <h1>Pesan Penginapan</h1>
            <p class="text-muted">Isi data di bawah ini. Unit akan dipilihkan otomatis oleh sistem sesuai ketersediaan.</p>
        </div>

        <div class="card">
            <form method="POST" action="{{ route('publik.pesan.simpan') }}" id="form-pesan">
                @csrf
                <div class="form-grid">
                    <x-field name="nama" label="Nama" required class="full">
                        <input type="text" id="nama" name="nama" value="{{ old('nama') }}" required
                            @if($errors->has('nama')) aria-invalid="true" aria-describedby="nama-error" @endif>
                    </x-field>

                    <x-field name="no_telepon" label="Nomor Telepon" hint="8-15 digit angka, tanpa spasi/strip." required>
                        <input type="text" id="no_telepon" name="no_telepon" value="{{ old('no_telepon') }}" placeholder="08xxxxxxxxxx" required
                            @if($errors->has('no_telepon')) aria-invalid="true" aria-describedby="no_telepon-error" @endif>
                    </x-field>

                    <x-field name="id_layanan" label="Tipe Penginapan" required>
                        <select id="id_layanan" name="id_layanan" required
                            @if($errors->has('id_layanan')) aria-invalid="true" aria-describedby="id_layanan-error" @endif>
                            <option value="">-- Pilih tipe --</option>
                            @foreach ($tipeList as $t)
                                <option value="{{ $t->id_layanan }}"
                                    data-weekday="{{ $tarifMap[$t->id_layanan]['weekday'] ?? 0 }}"
                                    data-weekend="{{ $tarifMap[$t->id_layanan]['weekend'] ?? 0 }}"
                                    @selected(old('id_layanan', $tipeTerpilih) == $t->id_layanan)>
                                    {{ $t->nama_layanan }} (maks {{ $t->kapasitas }} orang)
                                </option>
                            @endforeach
                        </select>
                    </x-field>

                    <x-field name="tgl_check_in" label="Check-in" required>
                        <input type="date" id="tgl_check_in" name="tgl_check_in" value="{{ old('tgl_check_in', $checkInTerpilih) }}" required
                            @if($errors->has('tgl_check_in')) aria-invalid="true" aria-describedby="tgl_check_in-error" @endif>
                    </x-field>

                    <x-field name="tgl_check_out" label="Check-out" required>
                        <input type="date" id="tgl_check_out" name="tgl_check_out" value="{{ old('tgl_check_out', $checkOutTerpilih) }}" required
                            @if($errors->has('tgl_check_out')) aria-invalid="true" aria-describedby="tgl_check_out-error" @endif>
                    </x-field>

                    <x-field name="jumlah_tamu" label="Jumlah Tamu" required>
                        <input type="number" id="jumlah_tamu" name="jumlah_tamu" min="1" value="{{ old('jumlah_tamu', 1) }}" required
                            @if($errors->has('jumlah_tamu')) aria-invalid="true" aria-describedby="jumlah_tamu-error" @endif>
                    </x-field>

                    <x-field name="jenis_kendaraan" label="Kendaraan (opsional)" hint="Mobil / Motor / Bus">
                        <input type="text" id="jenis_kendaraan" name="jenis_kendaraan" value="{{ old('jenis_kendaraan') }}">
                    </x-field>
                </div>

                <div class="summary-box" id="ringkasan-harga" style="margin-top:var(--s-5); display:none;">
                    <div class="row-between">
                        <span>Perkiraan total (<span id="ringkasan-malam">0</span> malam)</span>
                        <span class="total" id="ringkasan-total">Rp 0</span>
                    </div>
                    <small class="hint">Harga akhir ditentukan sistem saat reservasi disimpan.</small>
                </div>

                <div class="form-actions">
                    <a href="{{ route('publik.beranda') }}" class="btn btn-ghost">Batal</a>
                    <button type="submit" class="btn btn-primary">Pesan Sekarang</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    (function () {
        var form = document.getElementById("form-pesan");
        if (!form) return;
        var tipe = form.querySelector("#id_layanan");
        var checkIn = form.querySelector("#tgl_check_in");
        var checkOut = form.querySelector("#tgl_check_out");
        var box = document.getElementById("ringkasan-harga");
        var elMalam = document.getElementById("ringkasan-malam");
        var elTotal = document.getElementById("ringkasan-total");

        function format(n) {
            return "Rp " + Number(n).toLocaleString("id-ID");
        }

        function hitung() {
            var opt = tipe.options[tipe.selectedIndex];
            if (!opt || !opt.value || !checkIn.value || !checkOut.value) {
                box.style.display = "none";
                return;
            }
            var masuk = new Date(checkIn.value + "T00:00:00");
            var keluar = new Date(checkOut.value + "T00:00:00");
            var malam = Math.round((keluar - masuk) / 86400000);
            if (malam <= 0) {
                box.style.display = "none";
                return;
            }
            var weekday = Number(opt.dataset.weekday || 0);
            var weekend = Number(opt.dataset.weekend || 0);
            var total = 0;
            var kursor = new Date(masuk);
            for (var i = 0; i < malam; i++) {
                var hari = kursor.getDay();
                total += (hari === 0 || hari === 6) ? weekend : weekday;
                kursor.setDate(kursor.getDate() + 1);
            }
            elMalam.textContent = malam;
            elTotal.textContent = format(total);
            box.style.display = "block";
        }

        [tipe, checkIn, checkOut].forEach(function (el) {
            el.addEventListener("change", hitung);
        });
        hitung();
    })();
    </script>
@endsection
