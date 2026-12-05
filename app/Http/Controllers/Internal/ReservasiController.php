<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Services\IdService;
use App\Services\PesanErrorService;
use App\Services\TarifService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservasiController extends Controller
{
    protected array $statusList = ['Dipesan', 'Dibayar', 'Check-in', 'Selesai', 'Dibatalkan'];

    protected array $kanalList = ['Loket', 'WhatsApp', 'Tiket.com'];

    protected array $metodeList = ['Tunai', 'Transfer', 'Debit'];

    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari'));
        $status = trim((string) $request->query('status'));

        $query = DB::table('v_reservasi as r')
            ->join('pelanggan as p', 'p.id_pelanggan', '=', 'r.id_pelanggan')
            ->join('layanan as l', 'l.id_layanan', '=', 'r.id_layanan');

        if ($cari !== '') {
            $query->where(function ($q) use ($cari) {
                $q->where('r.id_reservasi', 'ilike', '%'.$cari.'%')
                    ->orWhere('p.nama', 'ilike', '%'.$cari.'%');
            });
        }

        if ($status !== '' && in_array($status, $this->statusList, true)) {
            $query->where('r.status_reservasi', $status);
        }

        $daftar = $query->orderByDesc('r.id_reservasi')
            ->select(
                'r.id_reservasi', 'p.nama as nama_pelanggan', 'l.nama_layanan', 'r.no_unit',
                'r.tgl_check_in', 'r.tgl_check_out', 'r.lama_menginap', 'r.jumlah_tamu', 'r.status_reservasi'
            )
            ->get();

        return view('internal.reservasi.index', [
            'daftar' => $daftar,
            'statusList' => $this->statusList,
            'cari' => $cari,
            'statusFilter' => $status,
        ]);
    }

    public function create()
    {
        return view('internal.reservasi.form', [
            'reservasi' => null,
            'idBaru' => IdService::next('reservasi_penginapan', 'id_reservasi', 'R'),
            'pelangganList' => $this->daftarPelanggan(),
            'unitList' => $this->daftarUnit(),
            'statusList' => $this->statusList,
            'kanalList' => $this->kanalList,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request, null, true);

        if ($data instanceof \Illuminate\Http\RedirectResponse) {
            return $data;
        }

        try {
            DB::transaction(function () use ($data) {
                $idPelanggan = $data['mode_pelanggan'] === 'baru'
                    ? $this->buatPelangganBaruTamu($data['pelanggan_baru_nama'], $data['pelanggan_baru_telepon'], $data['pelanggan_baru_alamat'] ?? null)
                    : $data['id_pelanggan'];

                DB::table('reservasi_penginapan')->insert([
                    'id_reservasi' => IdService::next('reservasi_penginapan', 'id_reservasi', 'R'),
                    'id_pelanggan' => $idPelanggan,
                    'id_layanan' => $data['id_layanan'],
                    'no_unit' => $data['no_unit'],
                    'id_karyawan' => session('id_karyawan'),
                    'tgl_check_in' => $data['tgl_check_in'],
                    'tgl_check_out' => $data['tgl_check_out'],
                    'jumlah_tamu' => $data['jumlah_tamu'],
                    'jenis_kendaraan' => $data['jenis_kendaraan'] ?: null,
                    'kanal_pemesanan' => $data['kanal_pemesanan'],
                    // Reservasi baru selalu berstatus Dipesan; status lain hanya
                    // boleh dicapai lewat transisi di update()/tandaiDibayar().
                    'status_reservasi' => 'Dipesan',
                ]);
            });
        } catch (QueryException $e) {
            return back()->withInput()->with('pesan_error', PesanErrorService::dariException($e));
        }

        return redirect()->route('internal.reservasi.index')->with('pesan_sukses', 'Reservasi berhasil ditambahkan.');
    }

    public function edit(string $id)
    {
        $reservasi = DB::table('reservasi_penginapan')->where('id_reservasi', $id)->first();

        if (! $reservasi) {
            abort(404);
        }

        return view('internal.reservasi.form', [
            'reservasi' => $reservasi,
            'idBaru' => null,
            'pelangganList' => $this->daftarPelanggan(),
            'unitList' => $this->daftarUnit(),
            'statusList' => $this->statusList,
            'kanalList' => $this->kanalList,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $reservasiLama = DB::table('reservasi_penginapan')->where('id_reservasi', $id)->first();

        if (! $reservasiLama) {
            abort(404);
        }

        $data = $this->validasi($request, $id);

        if ($data instanceof \Illuminate\Http\RedirectResponse) {
            return $data;
        }

        $opsiStatus = $this->transisiUntuk($reservasiLama->status_reservasi);
        $statusBaru = $request->input('status_reservasi');

        if (! $statusBaru || ! in_array($statusBaru, $opsiStatus, true)) {
            return back()->withInput()->with('pesan_error',
                'Perubahan status '.$reservasiLama->status_reservasi.' -> '.$statusBaru.' tidak diizinkan.');
        }

        try {
            DB::transaction(function () use ($data, $id, $reservasiLama, $statusBaru) {
                // Karyawan pencatat asli tidak ditimpa saat reservasi diubah.
                DB::table('reservasi_penginapan')->where('id_reservasi', $id)->update([
                    'id_pelanggan' => $data['id_pelanggan'],
                    'id_layanan' => $data['id_layanan'],
                    'no_unit' => $data['no_unit'],
                    'tgl_check_in' => $data['tgl_check_in'],
                    'tgl_check_out' => $data['tgl_check_out'],
                    'jumlah_tamu' => $data['jumlah_tamu'],
                    'jenis_kendaraan' => $data['jenis_kendaraan'] ?: null,
                    'kanal_pemesanan' => $data['kanal_pemesanan'],
                    'status_reservasi' => $statusBaru,
                ]);

                // Sinkronkan status unit supaya okupansi di dashboard Manajer berubah.
                if ($statusBaru === 'Check-in') {
                    DB::table('unit_penginapan')
                        ->where('id_layanan', $data['id_layanan'])
                        ->where('no_unit', $data['no_unit'])
                        ->where('status_unit', '!=', 'Perawatan')
                        ->update(['status_unit' => 'Terisi']);
                } elseif ($reservasiLama->status_reservasi === 'Check-in'
                    && in_array($statusBaru, ['Selesai', 'Dibatalkan'], true)) {
                    DB::table('unit_penginapan')
                        ->where('id_layanan', $data['id_layanan'])
                        ->where('no_unit', $data['no_unit'])
                        ->where('status_unit', '!=', 'Perawatan')
                        ->update(['status_unit' => 'Tersedia']);
                }
            });
        } catch (QueryException $e) {
            return back()->withInput()->with('pesan_error', PesanErrorService::dariException($e));
        }

        return redirect()->route('internal.reservasi.index')->with('pesan_sukses', 'Reservasi berhasil diperbarui.');
    }

    public function konfirmasiHapus(string $id)
    {
        $reservasi = DB::table('v_reservasi as r')
            ->join('pelanggan as p', 'p.id_pelanggan', '=', 'r.id_pelanggan')
            ->join('layanan as l', 'l.id_layanan', '=', 'r.id_layanan')
            ->where('r.id_reservasi', $id)
            ->select('r.*', 'p.nama as nama_pelanggan', 'l.nama_layanan')
            ->first();

        if (! $reservasi) {
            abort(404);
        }

        return view('internal.reservasi.hapus', compact('reservasi'));
    }

    public function destroy(string $id)
    {
        $reservasi = DB::table('reservasi_penginapan')->where('id_reservasi', $id)->first();

        if (! $reservasi) {
            abort(404);
        }

        try {
            DB::table('reservasi_penginapan')->where('id_reservasi', $id)->delete();
        } catch (QueryException $e) {
            return back()->with('pesan_error', PesanErrorService::dariException($e));
        }

        return redirect()->route('internal.reservasi.index')->with('pesan_sukses', 'Reservasi berhasil dihapus.');
    }

    public function konfirmasiBayar(string $id)
    {
        $reservasi = DB::table('v_reservasi as r')
            ->join('pelanggan as p', 'p.id_pelanggan', '=', 'r.id_pelanggan')
            ->join('layanan as l', 'l.id_layanan', '=', 'r.id_layanan')
            ->where('r.id_reservasi', $id)
            ->select('r.*', 'p.nama as nama_pelanggan', 'l.nama_layanan')
            ->first();

        if (! $reservasi) {
            abort(404);
        }

        if ($reservasi->status_reservasi !== 'Dipesan') {
            return back()->with('pesan_error', 'Hanya reservasi berstatus Dipesan yang dapat ditandai Dibayar.');
        }

        return view('internal.reservasi.bayar', [
            'reservasi' => $reservasi,
            'metodeList' => $this->metodeList,
        ]);
    }

    public function tandaiDibayar(Request $request, string $id)
    {
        $reservasi = DB::table('reservasi_penginapan')->where('id_reservasi', $id)->first();

        if (! $reservasi) {
            abort(404);
        }

        if ($reservasi->status_reservasi !== 'Dipesan') {
            return back()->with('pesan_error', 'Hanya reservasi berstatus Dipesan yang dapat ditandai Dibayar.');
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'metode_bayar' => 'required|in:'.implode(',', $this->metodeList),
        ], [
            'metode_bayar.required' => 'Metode bayar wajib dipilih.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $metodeBayar = $validator->validated()['metode_bayar'];

        try {
            DB::transaction(function () use ($reservasi, $metodeBayar) {
                $idTransaksiBaru = IdService::next('transaksi', 'id_transaksi', 'T');

                DB::table('transaksi')->insert([
                    'id_transaksi' => $idTransaksiBaru,
                    'id_pelanggan' => $reservasi->id_pelanggan,
                    'id_karyawan' => session('id_karyawan'),
                    'waktu_transaksi' => now(),
                    'kanal_pemesanan' => $reservasi->kanal_pemesanan,
                    'metode_bayar' => $metodeBayar,
                ]);

                // Hitung harga per malam (Weekday/Weekend bisa berbeda tarif).
                $malamWeekday = 0;
                $malamWeekend = 0;
                $hargaWeekday = 0;
                $hargaWeekend = 0;

                $tanggal = new \DateTime($reservasi->tgl_check_in);
                $akhir = new \DateTime($reservasi->tgl_check_out);
                while ($tanggal < $akhir) {
                    $jenisHari = TarifService::jenisHari($tanggal->format('Y-m-d'));
                    $harga = TarifService::harga($reservasi->id_layanan, $tanggal->format('Y-m-d')) ?? 0;

                    if ($jenisHari === 'Weekend') {
                        $malamWeekend++;
                        $hargaWeekend = $harga;
                    } else {
                        $malamWeekday++;
                        $hargaWeekday = $harga;
                    }

                    $tanggal->modify('+1 day');
                }

                if ($malamWeekend === 0 || $malamWeekday === 0 || $hargaWeekday === $hargaWeekend) {
                    // Semua malam berharga sama: satu baris detail.
                    DB::table('detail_transaksi')->insert([
                        'id_transaksi' => $idTransaksiBaru,
                        'no_urut' => 1,
                        'id_layanan' => $reservasi->id_layanan,
                        'jumlah' => $malamWeekday + $malamWeekend,
                        'harga_satuan' => $malamWeekend > 0 ? $hargaWeekend : $hargaWeekday,
                    ]);
                } else {
                    // Harga berbeda: pisah baris weekday (no_urut 1) & weekend (no_urut 2).
                    DB::table('detail_transaksi')->insert([
                        'id_transaksi' => $idTransaksiBaru,
                        'no_urut' => 1,
                        'id_layanan' => $reservasi->id_layanan,
                        'jumlah' => $malamWeekday,
                        'harga_satuan' => $hargaWeekday,
                    ]);
                    DB::table('detail_transaksi')->insert([
                        'id_transaksi' => $idTransaksiBaru,
                        'no_urut' => 2,
                        'id_layanan' => $reservasi->id_layanan,
                        'jumlah' => $malamWeekend,
                        'harga_satuan' => $hargaWeekend,
                    ]);
                }

                DB::table('reservasi_penginapan')->where('id_reservasi', $reservasi->id_reservasi)->update([
                    'id_transaksi' => $idTransaksiBaru,
                    'status_reservasi' => 'Dibayar',
                ]);
            });
        } catch (QueryException $e) {
            return back()->with('pesan_error', PesanErrorService::dariException($e));
        }

        return redirect()->route('internal.dashboard')->with('pesan_sukses', 'Reservasi '.$id.' berhasil ditandai Dibayar.');
    }

    /**
     * Opsi status yang boleh dipilih saat ubah, mengikuti aturan transisi
     * pada trigger database (trg_cek_reservasi).
     */
    protected function transisiUntuk(string $statusSaatIni): array
    {
        return match ($statusSaatIni) {
            'Dipesan' => ['Dipesan', 'Dibatalkan'],
            'Dibayar' => ['Dibayar', 'Check-in', 'Dibatalkan'],
            'Check-in' => ['Check-in', 'Selesai'],
            default => [$statusSaatIni], // Selesai, Dibatalkan: status akhir.
        };
    }

    // -------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------

    protected function daftarPelanggan()
    {
        return DB::table('pelanggan')
            ->where('is_tamu_penginapan', true)
            ->orderBy('nama')
            ->get();
    }

    protected function daftarUnit()
    {
        return DB::table('unit_penginapan as u')
            ->join('layanan as l', 'l.id_layanan', '=', 'u.id_layanan')
            ->orderBy('l.nama_layanan')
            ->orderBy('u.no_unit')
            ->select('u.id_layanan', 'u.no_unit', 'u.status_unit', 'l.nama_layanan')
            ->get();
    }

    /**
     * Daftarkan pelanggan baru (walk-in) sebagai tamu penginapan, dipakai saat
     * petugas FO mendaftarkan tamu langsung dari form Tambah Reservasi.
     */
    protected function buatPelangganBaruTamu(string $nama, string $noTelepon, ?string $alamat): string
    {
        $id = IdService::next('pelanggan', 'id_pelanggan', 'P');

        DB::table('pelanggan')->insert([
            'id_pelanggan' => $id,
            'nama' => $nama,
            'no_telepon' => $noTelepon,
            'is_grup' => false,
            'is_tamu_penginapan' => true,
            'is_ots' => false,
            'alamat' => $alamat ?: null,
        ]);

        return $id;
    }

    /**
     * Validasi input form reservasi. Mengembalikan array data valid,
     * atau RedirectResponse berisi pesan error bila tidak valid.
     *
     * $izinkanPelangganBaru hanya true dari store() (form Tambah): bila mode
     * pelanggan "baru" dipilih, id_pelanggan diganti data pelanggan_baru_*.
     */
    protected function validasi(Request $request, ?string $idSaatIni = null, bool $izinkanPelangganBaru = false)
    {
        $mode = $izinkanPelangganBaru && $request->input('mode_pelanggan') === 'baru' ? 'baru' : 'lama';

        $pesanKustom = [
            'id_pelanggan.required' => 'Pelanggan wajib dipilih.',
            'pelanggan_baru_nama.required' => 'Nama pelanggan baru wajib diisi.',
            'pelanggan_baru_telepon.required' => 'Nomor telepon pelanggan baru wajib diisi.',
            'pelanggan_baru_telepon.regex' => 'Nomor telepon harus berupa 8-15 digit angka.',
            'unit.required' => 'Unit wajib dipilih.',
            'tgl_check_in.required' => 'Tanggal check-in wajib diisi.',
            'tgl_check_out.required' => 'Tanggal check-out wajib diisi.',
            'jumlah_tamu.required' => 'Jumlah tamu wajib diisi.',
            'jumlah_tamu.integer' => 'Jumlah tamu harus berupa angka.',
            'jumlah_tamu.min' => 'Jumlah tamu minimal 1 orang.',
            'kanal_pemesanan.required' => 'Kanal pemesanan wajib dipilih.',
        ];

        $rules = [
            'unit' => 'required|string',
            'tgl_check_in' => 'required|date',
            'tgl_check_out' => 'required|date',
            'jumlah_tamu' => 'required|integer|min:1',
            'jenis_kendaraan' => 'nullable|string|max:20',
            'kanal_pemesanan' => 'required|in:'.implode(',', $this->kanalList),
        ];

        if ($mode === 'baru') {
            $rules['pelanggan_baru_nama'] = 'required|string|max:100';
            $rules['pelanggan_baru_telepon'] = ['required', 'regex:/^[0-9]{8,15}$/'];
            $rules['pelanggan_baru_alamat'] = 'nullable|string|max:150';
        } else {
            $rules['id_pelanggan'] = 'required|string';
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules, $pesanKustom);

        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        $data = $validator->validated();
        $data['mode_pelanggan'] = $mode;

        if ($mode === 'baru') {
            $sudahAda = DB::table('pelanggan')->where('no_telepon', $data['pelanggan_baru_telepon'])->first();
            if ($sudahAda) {
                return back()->withInput()->with('pesan_error',
                    'Nomor telepon ini sudah terdaftar atas nama "'.($sudahAda->nama ?? $sudahAda->nama_rombongan ?? $sudahAda->id_pelanggan).'". Gunakan pilihan "Pelanggan Terdaftar" untuk memilihnya.');
            }
        }

        [$idLayanan, $noUnit] = array_pad(explode('|', $data['unit']), 2, null);

        if (! $idLayanan || $noUnit === null) {
            return back()->withInput()->with('pesan_error', 'Unit yang dipilih tidak valid.');
        }

        $unit = DB::table('unit_penginapan')
            ->where('id_layanan', $idLayanan)
            ->where('no_unit', $noUnit)
            ->first();

        if (! $unit) {
            return back()->withInput()->with('pesan_error', 'Unit yang dipilih tidak ditemukan.');
        }

        if (strtotime($data['tgl_check_out']) <= strtotime($data['tgl_check_in'])) {
            return back()->withInput()->with('pesan_error', 'Tanggal check-out harus setelah tanggal check-in.');
        }

        if ($unit->status_unit === 'Perawatan') {
            return back()->withInput()->with('pesan_error', 'Unit ini sedang dalam perawatan dan tidak dapat dipesan.');
        }

        $tipe = DB::table('tipe_penginapan')->where('id_layanan', $idLayanan)->first();
        if ($tipe && $data['jumlah_tamu'] > $tipe->kapasitas) {
            return back()->withInput()->with('pesan_error',
                'Jumlah tamu ('.$data['jumlah_tamu'].') melebihi kapasitas unit ('.$tipe->kapasitas.' orang).');
        }

        $bentrokQuery = DB::table('reservasi_penginapan')
            ->where('id_layanan', $idLayanan)
            ->where('no_unit', $noUnit)
            ->whereIn('status_reservasi', ['Dipesan', 'Dibayar', 'Check-in'])
            ->where('tgl_check_in', '<', $data['tgl_check_out'])
            ->where('tgl_check_out', '>', $data['tgl_check_in']);

        if ($idSaatIni) {
            $bentrokQuery->where('id_reservasi', '!=', $idSaatIni);
        }

        $bentrok = $bentrokQuery->first();

        if ($bentrok) {
            return back()->withInput()->with('pesan_error',
                'Tanggal bentrok dengan reservasi '.$bentrok->id_reservasi.' pada unit yang sama.');
        }

        $data['id_layanan'] = $idLayanan;
        $data['no_unit'] = $noUnit;

        return $data;
    }
}
