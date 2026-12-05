<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        return match (session('peran')) {
            'fo' => $this->dashboardFo(),
            'tix' => $this->dashboardTix(),
            'fin' => $this->dashboardFin(),
            'mgr' => $this->dashboardMgr($request),
            default => abort(403),
        };
    }

    protected function dashboardFo()
    {
        $menungguBayar = DB::table('reservasi_penginapan')->where('status_reservasi', 'Dipesan')->count();
        $dibayarBelumCheckin = DB::table('reservasi_penginapan')->where('status_reservasi', 'Dibayar')->count();
        $sedangMenginap = DB::table('reservasi_penginapan')->where('status_reservasi', 'Check-in')->count();
        $unitPerawatan = DB::table('unit_penginapan')->where('status_unit', 'Perawatan')->count();

        $perluDitindaklanjuti = DB::table('reservasi_penginapan as r')
            ->join('pelanggan as p', 'p.id_pelanggan', '=', 'r.id_pelanggan')
            ->join('layanan as l', 'l.id_layanan', '=', 'r.id_layanan')
            ->whereIn('r.status_reservasi', ['Dipesan', 'Dibayar', 'Check-in'])
            ->orderBy('r.tgl_check_in')
            ->select('r.id_reservasi', 'p.nama as nama_pelanggan', 'l.nama_layanan', 'r.no_unit',
                'r.tgl_check_in', 'r.tgl_check_out', 'r.status_reservasi')
            ->get();

        return view('internal.dashboard.fo', compact(
            'menungguBayar', 'dibayarBelumCheckin', 'sedangMenginap', 'unitPerawatan', 'perluDitindaklanjuti'
        ));
    }

    protected function dashboardTix()
    {
        $jumlahTransaksi = DB::table('transaksi')->count();

        $pendapatan = DB::table('detail_transaksi as d')
            ->join('layanan as l', 'l.id_layanan', '=', 'd.id_layanan')
            ->where('l.jenis_layanan', '!=', 'Penginapan')
            ->sum(DB::raw('d.jumlah * d.harga_satuan'));

        $perKanal = DB::table('transaksi')
            ->select('kanal_pemesanan', DB::raw('count(*) as jumlah'))
            ->groupBy('kanal_pemesanan')
            ->get();

        $perMetode = DB::table('transaksi')
            ->select('metode_bayar', DB::raw('count(*) as jumlah'))
            ->groupBy('metode_bayar')
            ->get();

        $terbaru = DB::table('transaksi as t')
            ->join('pelanggan as p', 'p.id_pelanggan', '=', 't.id_pelanggan')
            ->orderByDesc('t.waktu_transaksi')
            ->limit(5)
            ->select('t.id_transaksi', 'p.nama as nama_pelanggan', 't.waktu_transaksi', 't.kanal_pemesanan', 't.metode_bayar')
            ->get();

        return view('internal.dashboard.tix', compact(
            'jumlahTransaksi', 'pendapatan', 'perKanal', 'perMetode', 'terbaru'
        ));
    }

    protected function dashboardFin()
    {
        $totalPendapatan = DB::table('detail_transaksi')->sum(DB::raw('jumlah * harga_satuan'));
        $jumlahTransaksi = DB::table('transaksi')->count();
        $reservasiDibayar = DB::table('reservasi_penginapan')->where('status_reservasi', 'Dibayar')->count();
        $reservasiDipesan = DB::table('reservasi_penginapan')->where('status_reservasi', 'Dipesan')->count();

        $perMetode = DB::table('transaksi')
            ->select('metode_bayar', DB::raw('count(*) as jumlah'))
            ->groupBy('metode_bayar')
            ->get();

        $menungguBayar = DB::table('reservasi_penginapan as r')
            ->join('pelanggan as p', 'p.id_pelanggan', '=', 'r.id_pelanggan')
            ->join('layanan as l', 'l.id_layanan', '=', 'r.id_layanan')
            ->where('r.status_reservasi', 'Dipesan')
            ->orderBy('r.tgl_check_in')
            ->select('r.id_reservasi', 'p.nama as nama_pelanggan', 'l.nama_layanan', 'r.no_unit',
                'r.tgl_check_in', 'r.tgl_check_out')
            ->get();

        return view('internal.dashboard.fin', compact(
            'totalPendapatan', 'jumlahTransaksi', 'reservasiDibayar', 'reservasiDipesan', 'perMetode', 'menungguBayar'
        ));
    }

    protected function dashboardMgr(Request $request)
    {
        $periode = $this->resolvePeriode($request);
        $dari = $periode['dari'];
        $sampaiEksklusif = $periode['sampai'] ? $periode['sampai']->copy()->addDay() : null;

        $totalUnit = DB::table('unit_penginapan')->count();
        $unitTersedia = DB::table('unit_penginapan')->where('status_unit', 'Tersedia')->count();

        [$okupansiMulai, $okupansiSelesaiEksklusif] = $periode['isAllTime']
            ? $this->rentangSemuaWaktuReservasi()
            : [$dari, $sampaiEksklusif];

        $okupansi = $this->hitungOkupansi($okupansiMulai, $okupansiSelesaiEksklusif, $totalUnit);

        $totalReservasi = $this->queryReservasiPeriode($dari, $sampaiEksklusif)->count();

        $perStatusReservasi = $this->queryReservasiPeriode($dari, $sampaiEksklusif)
            ->select('status_reservasi', DB::raw('count(*) as jumlah'))
            ->groupBy('status_reservasi')
            ->get();

        $pendapatanPenginapan = $this->pendapatanPeriode(true, $dari, $sampaiEksklusif);
        $pendapatanTiketPaket = $this->pendapatanPeriode(false, $dari, $sampaiEksklusif);

        $bandingPenginapan = null;
        $bandingTiketPaket = null;

        if (! $periode['isAllTime']) {
            $panjangHari = $dari->diffInDays($sampaiEksklusif);
            $sampaiSebelumEksklusif = $dari->copy();
            $dariSebelum = $dari->copy()->subDays($panjangHari);

            $bandingPenginapan = $this->bandingkan(
                $pendapatanPenginapan,
                $this->pendapatanPeriode(true, $dariSebelum, $sampaiSebelumEksklusif)
            );
            $bandingTiketPaket = $this->bandingkan(
                $pendapatanTiketPaket,
                $this->pendapatanPeriode(false, $dariSebelum, $sampaiSebelumEksklusif)
            );
        }

        $perStatusUnit = DB::table('unit_penginapan')
            ->select('status_unit', DB::raw('count(*) as jumlah'))
            ->groupBy('status_unit')
            ->get();

        return view('internal.dashboard.mgr', compact(
            'okupansi', 'unitTersedia', 'totalUnit', 'totalReservasi',
            'pendapatanPenginapan', 'pendapatanTiketPaket', 'perStatusReservasi', 'perStatusUnit',
            'periode', 'bandingPenginapan', 'bandingTiketPaket'
        ));
    }

    // -------------------------------------------------------------
    // Helper: filter periode dashboard Manajer
    // -------------------------------------------------------------

    /**
     * Baca & validasi query string ?dari=&sampai= (format Y-m-d). Default
     * (tanpa parameter sama sekali) adalah "Semua waktu" tanpa filter.
     */
    protected function resolvePeriode(Request $request): array
    {
        $dariInput = trim((string) $request->query('dari'));
        $sampaiInput = trim((string) $request->query('sampai'));

        if ($dariInput === '' && $sampaiInput === '') {
            return ['dari' => null, 'sampai' => null, 'error' => null, 'label' => 'Semua waktu', 'isAllTime' => true];
        }

        $dari = $this->parseTanggal($dariInput);
        $sampai = $this->parseTanggal($sampaiInput);

        if (! $dari || ! $sampai) {
            return [
                'dari' => null, 'sampai' => null,
                'error' => 'Format tanggal tidak valid. Menampilkan semua waktu.',
                'label' => 'Semua waktu', 'isAllTime' => true,
            ];
        }

        if ($sampai->lt($dari)) {
            return [
                'dari' => null, 'sampai' => null,
                'error' => 'Tanggal "Sampai" harus setelah atau sama dengan tanggal "Dari". Menampilkan semua waktu.',
                'label' => 'Semua waktu', 'isAllTime' => true,
            ];
        }

        return [
            'dari' => $dari, 'sampai' => $sampai, 'error' => null,
            'label' => 'Periode: '.$this->formatTanggalIndo($dari).' - '.$this->formatTanggalIndo($sampai),
            'isAllTime' => false,
        ];
    }

    protected function parseTanggal(string $value): ?Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $c = Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Exception $e) {
            return null;
        }

        return $c->format('Y-m-d') === $value ? $c : null;
    }

    protected function formatTanggalIndo(Carbon $c): string
    {
        $bulan = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

        return $c->day.' '.$bulan[$c->month].' '.$c->year;
    }

    /**
     * Rentang tanggal reservasi paling awal sampai paling akhir, dipakai
     * sebagai dasar perhitungan okupansi saat periode = Semua waktu.
     */
    protected function rentangSemuaWaktuReservasi(): array
    {
        $row = DB::table('reservasi_penginapan')
            ->selectRaw('MIN(tgl_check_in) as mulai, MAX(tgl_check_out) as selesai')
            ->first();

        if (! $row || ! $row->mulai || ! $row->selesai) {
            return [null, null];
        }

        return [Carbon::parse($row->mulai), Carbon::parse($row->selesai)];
    }

    /**
     * Okupansi berbasis periode = (total malam-unit terisi pada periode) /
     * (jumlah unit x jumlah malam periode), hanya reservasi berstatus
     * Check-in/Selesai yang beririsan dengan periode. $selesaiEksklusif
     * adalah batas akhir periode TIDAK termasuk (mis. tgl_check_out).
     */
    protected function hitungOkupansi(?Carbon $mulai, ?Carbon $selesaiEksklusif, int $totalUnit): float
    {
        if (! $mulai || ! $selesaiEksklusif || $totalUnit <= 0) {
            return 0.0;
        }

        $jumlahMalamPeriode = $mulai->diffInDays($selesaiEksklusif);

        if ($jumlahMalamPeriode <= 0) {
            return 0.0;
        }

        $reservasi = DB::table('reservasi_penginapan')
            ->whereIn('status_reservasi', ['Check-in', 'Selesai'])
            ->where('tgl_check_in', '<', $selesaiEksklusif->toDateString())
            ->where('tgl_check_out', '>', $mulai->toDateString())
            ->select('tgl_check_in', 'tgl_check_out')
            ->get();

        $totalMalamTerisi = 0;
        foreach ($reservasi as $r) {
            $mulaiIrisan = Carbon::parse($r->tgl_check_in)->max($mulai);
            $selesaiIrisan = Carbon::parse($r->tgl_check_out)->min($selesaiEksklusif);
            $totalMalamTerisi += $mulaiIrisan->diffInDays($selesaiIrisan);
        }

        $kapasitasMalam = $totalUnit * $jumlahMalamPeriode;

        return $kapasitasMalam > 0 ? min(100.0, round($totalMalamTerisi / $kapasitasMalam * 100, 1)) : 0.0;
    }

    /**
     * Query reservasi yang beririsan dengan periode [mulai, selesaiEksklusif).
     * Tanpa periode (null), mengembalikan seluruh reservasi (perilaku lama).
     */
    protected function queryReservasiPeriode(?Carbon $dari, ?Carbon $sampaiEksklusif)
    {
        $query = DB::table('reservasi_penginapan');

        if ($dari && $sampaiEksklusif) {
            $query->where('tgl_check_in', '<', $sampaiEksklusif->toDateString())
                ->where('tgl_check_out', '>', $dari->toDateString());
        }

        return $query;
    }

    /**
     * Total pendapatan (Penginapan, atau selain itu) dari transaksi dengan
     * waktu_transaksi di dalam [dari, sampaiEksklusif). Tanpa periode (null),
     * mengembalikan total sepanjang masa (perilaku lama).
     */
    protected function pendapatanPeriode(bool $penginapan, ?Carbon $dari, ?Carbon $sampaiEksklusif): int
    {
        $query = DB::table('detail_transaksi as d')
            ->join('layanan as l', 'l.id_layanan', '=', 'd.id_layanan')
            ->join('transaksi as t', 't.id_transaksi', '=', 'd.id_transaksi')
            ->where('l.jenis_layanan', $penginapan ? '=' : '!=', 'Penginapan');

        if ($dari && $sampaiEksklusif) {
            $query->where('t.waktu_transaksi', '>=', $dari->toDateString())
                ->where('t.waktu_transaksi', '<', $sampaiEksklusif->toDateString());
        }

        return (int) $query->sum(DB::raw('d.jumlah * d.harga_satuan'));
    }

    /**
     * Bandingkan angka sekarang terhadap periode sebelumnya (panjang sama).
     */
    protected function bandingkan(int $sekarang, int $sebelumnya): array
    {
        if ($sebelumnya <= 0) {
            return ['baru' => $sekarang > 0, 'persen' => null, 'arah' => $sekarang > 0 ? 'naik' : 'tetap'];
        }

        $persen = round((($sekarang - $sebelumnya) / $sebelumnya) * 100, 1);

        return [
            'baru' => false,
            'persen' => abs($persen),
            'arah' => $persen > 0 ? 'naik' : ($persen < 0 ? 'turun' : 'tetap'),
        ];
    }
}
