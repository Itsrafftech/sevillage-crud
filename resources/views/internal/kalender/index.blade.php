@extends('layouts.internal')

@section('judul', 'Kalender Glamping')

@section('konten')
    <div class="page-head">
        <div>
            <div class="breadcrumb">Kalender</div>
            <h1>Kalender Ketersediaan Glamping</h1>
        </div>
        @if (session('peran') === 'mgr')
            <span class="chip">
                <svg class="icon" aria-hidden="true" style="width:14px;height:14px;"><use href="#i-shield"></use></svg>
                Tampilan hanya baca
            </span>
        @endif
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="kalender-toolbar">
                <button type="button" class="btn btn-ghost btn-icon" id="btnBulanSebelum" aria-label="Bulan sebelumnya">
                    <svg class="icon" aria-hidden="true" style="transform:rotate(180deg);"><use href="#i-chevron-right"></use></svg>
                </button>
                <span class="kalender-bulan" id="labelBulan">&nbsp;</span>
                <button type="button" class="btn btn-ghost btn-icon" id="btnBulanBerikut" aria-label="Bulan berikutnya">
                    <svg class="icon" aria-hidden="true"><use href="#i-chevron-right"></use></svg>
                </button>
                <button type="button" class="btn btn-outline btn-sm" id="btnHariIni">Hari ini</button>
            </div>

            <div class="kalender-grid" id="kalenderGrid" aria-live="polite">
                <div class="dow">Min</div><div class="dow">Sen</div><div class="dow">Sel</div>
                <div class="dow">Rab</div><div class="dow">Kam</div><div class="dow">Jum</div><div class="dow">Sab</div>
            </div>

            <div class="kalender-legend">
                <span><i class="dot dot-empty"></i> Kosong</span>
                <span><i class="dot dot-partial"></i> Sebagian terisi</span>
                <span><i class="dot dot-full"></i> Penuh</span>
                <span>Angka menunjukkan unit terisi / total unit</span>
            </div>
        </div>

        <div class="card">
            <h3 id="labelPanel">Pilih tanggal</h3>
            <p class="text-sm text-muted" id="panelKeterangan">Klik salah satu tanggal pada kalender untuk melihat detail ketersediaan unit.</p>
            <div class="kalender-panel-list" id="panelDaftar"></div>
        </div>
    </div>

    <script type="application/json" id="data-kalender-url">{!! json_encode(route('internal.kalender.data')) !!}</script>

    <script>
    (function () {
        var urlData = JSON.parse(document.getElementById('data-kalender-url').textContent);
        var hariNama = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        var bulanNama = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        var hariIni = new Date();
        hariIni.setHours(0, 0, 0, 0);
        var bulanTampil = new Date(hariIni.getFullYear(), hariIni.getMonth(), 1);
        var tanggalTerpilih = formatTanggal(hariIni);
        var dataBulan = null;

        var grid = document.getElementById('kalenderGrid');
        var labelBulan = document.getElementById('labelBulan');
        var labelPanel = document.getElementById('labelPanel');
        var panelKeterangan = document.getElementById('panelKeterangan');
        var panelDaftar = document.getElementById('panelDaftar');

        function formatTanggal(d) {
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }

        function formatTanggalIndo(ymd) {
            var p = ymd.split('-');
            return parseInt(p[2], 10) + ' ' + bulanNama[parseInt(p[1], 10) - 1] + ' ' + p[0];
        }

        function muatBulan() {
            var kunci = bulanTampil.getFullYear() + '-' + String(bulanTampil.getMonth() + 1).padStart(2, '0');
            labelBulan.textContent = bulanNama[bulanTampil.getMonth()] + ' ' + bulanTampil.getFullYear();

            fetch(urlData + '?bulan=' + kunci)
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    dataBulan = json;
                    renderGrid();
                    renderPanel();
                });
        }

        function renderGrid() {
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
                var terisi = (dataBulan && dataBulan.hari && dataBulan.hari[kunciTanggal] !== undefined) ? dataBulan.hari[kunciTanggal] : 0;
                var total = dataBulan ? dataBulan.totalUnit : 0;

                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'kalender-day';
                if (terisi <= 0) {
                    btn.classList.add('is-empty');
                } else if (total > 0 && terisi >= total) {
                    btn.classList.add('is-full');
                } else {
                    btn.classList.add('is-partial');
                }
                if (tanggalObj < hariIni) btn.classList.add('is-past');
                if (kunciTanggal === tanggalTerpilih) btn.classList.add('is-selected');

                var spanTgl = document.createElement('span');
                spanTgl.className = 'tgl';
                spanTgl.textContent = tgl;
                var spanFrac = document.createElement('span');
                spanFrac.className = 'frac';
                spanFrac.textContent = terisi + '/' + total;

                btn.appendChild(spanTgl);
                btn.appendChild(spanFrac);
                btn.addEventListener('click', function (kunci) {
                    return function () {
                        tanggalTerpilih = kunci;
                        renderGrid();
                        renderPanel();
                    };
                }(kunciTanggal));

                grid.appendChild(btn);
            }
        }

        function renderPanel() {
            if (!dataBulan) return;

            labelPanel.textContent = formatTanggalIndo(tanggalTerpilih);
            panelKeterangan.textContent = '';
            panelDaftar.innerHTML = '';

            var reservasiTanggal = dataBulan.reservasi.filter(function (r) {
                return r.tgl_check_in <= tanggalTerpilih && tanggalTerpilih < r.tgl_check_out;
            });

            dataBulan.unitList.forEach(function (u) {
                var r = reservasiTanggal.find(function (x) { return x.id_layanan === u.id_layanan && String(x.no_unit) === String(u.no_unit); });

                var status = 'Tersedia';
                if (u.status_unit === 'Perawatan') status = 'Perawatan';
                else if (r) status = r.status_reservasi;

                var item = document.createElement('div');
                item.className = 'kalender-panel-item';

                var badgeClass = {
                    'Tersedia': 'badge-aktif',
                    'Dipesan': 'badge-dipesan',
                    'Dibayar': 'badge-dibayar',
                    'Check-in': 'badge-checkin',
                    'Perawatan': 'badge-dibatalkan',
                }[status] || 'badge-aktif';

                var html = '<span class="unit-nama">' + u.nama_layanan + ' #' + u.no_unit + '</span>';
                html += '<span class="badge ' + badgeClass + '">' + status + '</span>';
                if (r) {
                    html += '<div class="unit-info" style="margin-top:6px;">'
                        + 'Pelanggan: ' + r.nama_pelanggan + '<br>'
                        + 'Kode reservasi: ' + r.id_reservasi + '<br>'
                        + 'Menginap: ' + formatTanggalIndo(r.tgl_check_in) + ' &ndash; ' + formatTanggalIndo(r.tgl_check_out)
                        + '</div>';
                }
                item.innerHTML = html;
                panelDaftar.appendChild(item);
            });
        }

        document.getElementById('btnBulanSebelum').addEventListener('click', function () {
            bulanTampil = new Date(bulanTampil.getFullYear(), bulanTampil.getMonth() - 1, 1);
            muatBulan();
        });
        document.getElementById('btnBulanBerikut').addEventListener('click', function () {
            bulanTampil = new Date(bulanTampil.getFullYear(), bulanTampil.getMonth() + 1, 1);
            muatBulan();
        });
        document.getElementById('btnHariIni').addEventListener('click', function () {
            bulanTampil = new Date(hariIni.getFullYear(), hariIni.getMonth(), 1);
            tanggalTerpilih = formatTanggal(hariIni);
            muatBulan();
        });

        muatBulan();
    })();
    </script>
@endsection
