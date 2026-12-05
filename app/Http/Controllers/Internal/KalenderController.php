<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KalenderController extends Controller
{
    // Status reservasi yang dianggap menghuni unit, sama dengan aturan bentrok
    // di ReservasiController::validasi() dan trigger fn_cek_reservasi().
    protected array $statusAktif = ['Dipesan', 'Dibayar', 'Check-in'];

    public function index()
    {
        return view('internal.kalender.index');
    }

    /**
     * Endpoint JSON read-only: data kalender satu bulan.
     * - Tanpa id_layanan/no_unit: data agregat semua unit (untuk halaman Kalender Glamping).
     * - Dengan id_layanan & no_unit: tanggal terisi unit tersebut saja (untuk mini-kalender form reservasi).
     * Masing-masing mode hanya menjalankan satu query reservasi per bulan.
     */
    public function data(Request $request)
    {
        $bulanInput = $request->query('bulan');
        $awal = ($bulanInput && preg_match('/^\d{4}-\d{2}$/', $bulanInput))
            ? Carbon::createFromFormat('Y-m-d', $bulanInput.'-01')->startOfMonth()
            : Carbon::today()->startOfMonth();
        $akhirEksklusif = $awal->copy()->addMonth();

        $idLayanan = $request->query('id_layanan');
        $noUnit = $request->query('no_unit');

        if ($idLayanan && $noUnit !== null && $noUnit !== '') {
            return $this->dataUnit($awal, $akhirEksklusif, $idLayanan, $noUnit, $request->query('kecuali'));
        }

        return $this->dataSemua($awal, $akhirEksklusif);
    }

    /**
     * $kecuali: id_reservasi yang dikecualikan dari hitungan terisi, dipakai saat
     * form Ubah Reservasi menampilkan kalender unit-nya sendiri (reservasi itu
     * sendiri tidak boleh dianggap bentrok dengan dirinya sendiri).
     */
    protected function dataUnit(Carbon $awal, Carbon $akhirEksklusif, string $idLayanan, $noUnit, ?string $kecuali = null)
    {
        $unit = DB::table('unit_penginapan as u')
            ->join('layanan as l', 'l.id_layanan', '=', 'u.id_layanan')
            ->where('u.id_layanan', $idLayanan)
            ->where('u.no_unit', $noUnit)
            ->select('u.id_layanan', 'u.no_unit', 'u.status_unit', 'l.nama_layanan')
            ->first();

        if (! $unit) {
            abort(404);
        }

        $reservasiQuery = DB::table('reservasi_penginapan')
            ->where('id_layanan', $idLayanan)
            ->where('no_unit', $noUnit)
            ->whereIn('status_reservasi', $this->statusAktif)
            ->where('tgl_check_in', '<', $akhirEksklusif->toDateString())
            ->where('tgl_check_out', '>', $awal->toDateString());

        if ($kecuali) {
            $reservasiQuery->where('id_reservasi', '!=', $kecuali);
        }

        $reservasi = $reservasiQuery->get();

        $tanggalTerisi = [];
        foreach ($reservasi as $r) {
            $mulai = Carbon::parse($r->tgl_check_in)->max($awal);
            $selesai = Carbon::parse($r->tgl_check_out)->min($akhirEksklusif);
            for ($d = $mulai->copy(); $d->lt($selesai); $d->addDay()) {
                $tanggalTerisi[] = $d->toDateString();
            }
        }

        return response()->json([
            'bulan' => $awal->format('Y-m'),
            'unit' => $unit,
            'tanggalTerisi' => array_values(array_unique($tanggalTerisi)),
        ]);
    }

    protected function dataSemua(Carbon $awal, Carbon $akhirEksklusif)
    {
        $totalUnit = DB::table('unit_penginapan')->count();

        $unitList = DB::table('unit_penginapan as u')
            ->join('layanan as l', 'l.id_layanan', '=', 'u.id_layanan')
            ->orderBy('l.nama_layanan')
            ->orderBy('u.no_unit')
            ->select('u.id_layanan', 'u.no_unit', 'u.status_unit', 'l.nama_layanan')
            ->get();

        $reservasiBulan = DB::table('reservasi_penginapan as r')
            ->join('layanan as l', 'l.id_layanan', '=', 'r.id_layanan')
            ->join('pelanggan as p', 'p.id_pelanggan', '=', 'r.id_pelanggan')
            ->whereIn('r.status_reservasi', $this->statusAktif)
            ->where('r.tgl_check_in', '<', $akhirEksklusif->toDateString())
            ->where('r.tgl_check_out', '>', $awal->toDateString())
            ->select(
                'r.id_reservasi', 'r.id_layanan', 'r.no_unit', 'l.nama_layanan',
                'p.nama as nama_pelanggan', 'r.status_reservasi', 'r.tgl_check_in', 'r.tgl_check_out'
            )
            ->orderBy('l.nama_layanan')
            ->orderBy('r.no_unit')
            ->get();

        $hari = [];
        for ($d = $awal->copy(); $d->lt($akhirEksklusif); $d->addDay()) {
            $hari[$d->toDateString()] = 0;
        }
        foreach ($reservasiBulan as $r) {
            $mulai = Carbon::parse($r->tgl_check_in)->max($awal);
            $selesai = Carbon::parse($r->tgl_check_out)->min($akhirEksklusif);
            for ($d = $mulai->copy(); $d->lt($selesai); $d->addDay()) {
                $hari[$d->toDateString()]++;
            }
        }

        return response()->json([
            'bulan' => $awal->format('Y-m'),
            'totalUnit' => $totalUnit,
            'hari' => $hari,
            'reservasi' => $reservasiBulan,
            'unitList' => $unitList,
        ]);
    }
}
