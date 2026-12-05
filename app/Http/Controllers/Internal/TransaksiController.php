<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Services\IdService;
use App\Services\PesanErrorService;
use App\Services\TarifService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TransaksiController extends Controller
{
    protected array $metodeList = ['Tunai', 'Transfer', 'Debit'];

    protected array $kanalList = ['Loket', 'WhatsApp'];

    protected array $statusFilterList = [
        'pelunasan' => 'Pelunasan Reservasi',
        'langsung' => 'Transaksi Langsung',
    ];

    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari'));
        $status = trim((string) $request->query('status'));

        // Transaksi yang merupakan pelunasan reservasi penginapan tidak boleh
        // diubah/dihapus dari sini (lihat reservasiTerkait()). Dipakai juga
        // sebagai dasar filter "status" di bawah, karena tabel transaksi
        // sendiri tidak punya kolom status.
        $pelunasanMap = DB::table('reservasi_penginapan')
            ->whereNotNull('id_transaksi')
            ->pluck('id_reservasi', 'id_transaksi');

        $query = DB::table('transaksi as t')
            ->join('pelanggan as p', 'p.id_pelanggan', '=', 't.id_pelanggan');

        if ($cari !== '') {
            $query->where(function ($q) use ($cari) {
                $q->where('t.id_transaksi', 'ilike', '%'.$cari.'%')
                    ->orWhere('p.nama', 'ilike', '%'.$cari.'%');
            });
        }

        if ($status === 'pelunasan') {
            $query->whereIn('t.id_transaksi', $pelunasanMap->keys());
        } elseif ($status === 'langsung') {
            $query->whereNotIn('t.id_transaksi', $pelunasanMap->keys());
        }

        $transaksi = $query->orderByDesc('t.id_transaksi')
            ->select('t.id_transaksi', 'p.nama as nama_pelanggan', 't.waktu_transaksi',
                't.kanal_pemesanan', 't.metode_bayar')
            ->get();

        foreach ($transaksi as $t) {
            $items = DB::table('detail_transaksi as d')
                ->join('layanan as l', 'l.id_layanan', '=', 'd.id_layanan')
                ->where('d.id_transaksi', $t->id_transaksi)
                ->orderBy('d.no_urut')
                ->select('l.nama_layanan', 'd.jumlah', 'd.harga_satuan')
                ->get();

            $t->total = $items->sum(fn ($i) => $i->jumlah * $i->harga_satuan);

            if ($items->isEmpty()) {
                $t->ringkasan = '-';
            } else {
                $pertama = $items->first();
                $ringkasan = $pertama->nama_layanan.' x '.$pertama->jumlah;
                if ($items->count() > 1) {
                    $ringkasan .= ' +'.($items->count() - 1).' lainnya';
                }
                $t->ringkasan = $ringkasan;
            }

            $t->id_reservasi_pelunasan = $pelunasanMap[$t->id_transaksi] ?? null;
        }

        return view('internal.transaksi.index', [
            'transaksi' => $transaksi,
            'statusFilterList' => $this->statusFilterList,
            'cari' => $cari,
            'statusFilter' => $status,
        ]);
    }

    public function create()
    {
        return view('internal.transaksi.create', [
            'pelangganList' => DB::table('pelanggan')->orderBy('nama')->get(),
            'layananList' => $this->daftarLayananTiketPaket(),
            'metodeList' => $this->metodeList,
            'kanalList' => $this->kanalList,
        ]);
    }

    public function store(Request $request)
    {
        $mode = $request->input('mode_pelanggan') === 'baru' ? 'baru' : 'lama';

        $rules = [
            'id_layanan' => 'required|string',
            'jumlah' => 'required|integer|min:1',
            'tgl_kunjungan' => 'required|date',
            'metode_bayar' => 'required|in:'.implode(',', $this->metodeList),
            'kanal_pemesanan' => 'required|in:'.implode(',', $this->kanalList),
        ];

        $pesanKustom = [
            'id_pelanggan.required' => 'Pelanggan wajib dipilih.',
            'pelanggan_baru_nama.required' => 'Nama pelanggan baru wajib diisi.',
            'pelanggan_baru_telepon.required' => 'Nomor telepon pelanggan baru wajib diisi.',
            'pelanggan_baru_telepon.regex' => 'Nomor telepon harus berupa 8-15 digit angka.',
            'id_layanan.required' => 'Tiket/paket wajib dipilih.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.min' => 'Jumlah minimal 1.',
            'tgl_kunjungan.required' => 'Tanggal kunjungan wajib diisi.',
            'metode_bayar.required' => 'Metode bayar wajib dipilih.',
            'kanal_pemesanan.required' => 'Kanal pemesanan wajib dipilih.',
        ];

        if ($mode === 'baru') {
            $rules['pelanggan_baru_nama'] = 'required|string|max:100';
            $rules['pelanggan_baru_telepon'] = ['required', 'regex:/^[0-9]{8,15}$/'];
            $rules['pelanggan_baru_rombongan'] = 'nullable|string|max:100';
        } else {
            $rules['id_pelanggan'] = 'required|string|exists:pelanggan,id_pelanggan';
        }

        $validator = Validator::make($request->all(), $rules, $pesanKustom);

        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        $data = $validator->validated();

        if (strtotime($data['tgl_kunjungan']) < strtotime(date('Y-m-d'))) {
            return back()->withInput()->with('pesan_error', 'Tanggal kunjungan tidak boleh sebelum hari ini.');
        }

        $layanan = DB::table('layanan')->where('id_layanan', $data['id_layanan'])->first();
        if (! $layanan) {
            return back()->withInput()->with('pesan_error', 'Layanan tidak ditemukan.');
        }

        if ($layanan->jenis_layanan === 'Paket') {
            $paket = DB::table('paket')->where('id_layanan', $data['id_layanan'])->first();
            $minPax = $paket->min_pax ?? 20;
            if ($data['jumlah'] < $minPax) {
                return back()->withInput()->with('pesan_error', 'Paket ini membutuhkan minimal '.$minPax.' orang.');
            }
        }

        $harga = TarifService::harga($data['id_layanan'], $data['tgl_kunjungan']);
        if ($harga === null) {
            return back()->withInput()->with('pesan_error', 'Tarif untuk layanan ini belum tersedia pada tanggal tersebut.');
        }

        if ($mode === 'baru') {
            $sudahAda = DB::table('pelanggan')->where('no_telepon', $data['pelanggan_baru_telepon'])->first();
            if ($sudahAda) {
                return back()->withInput()->with('pesan_error',
                    'Nomor telepon ini sudah terdaftar atas nama "'.($sudahAda->nama ?? $sudahAda->nama_rombongan ?? $sudahAda->id_pelanggan).'". Gunakan pilihan "Pelanggan Terdaftar" untuk memilihnya.');
            }
        }

        try {
            DB::transaction(function () use ($data, $harga, $layanan, $mode) {
                $idPelanggan = $mode === 'baru'
                    ? $this->buatPelangganBaruOts(
                        $data['pelanggan_baru_nama'],
                        $data['pelanggan_baru_telepon'],
                        $layanan->jenis_layanan === 'Paket',
                        $data['pelanggan_baru_rombongan'] ?? null
                    )
                    : $data['id_pelanggan'];

                $idTransaksi = IdService::next('transaksi', 'id_transaksi', 'T');

                DB::table('transaksi')->insert([
                    'id_transaksi' => $idTransaksi,
                    'id_pelanggan' => $idPelanggan,
                    'id_karyawan' => session('id_karyawan'),
                    'waktu_transaksi' => now(),
                    'kanal_pemesanan' => $data['kanal_pemesanan'],
                    'metode_bayar' => $data['metode_bayar'],
                ]);

                DB::table('detail_transaksi')->insert([
                    'id_transaksi' => $idTransaksi,
                    'no_urut' => 1,
                    'id_layanan' => $data['id_layanan'],
                    'jumlah' => $data['jumlah'],
                    'harga_satuan' => $harga,
                ]);

                for ($i = 0; $i < $data['jumlah']; $i++) {
                    DB::table('tiket')->insert([
                        'no_tiket' => IdService::next('tiket', 'no_tiket', 'TK'),
                        'id_transaksi' => $idTransaksi,
                        'no_urut' => 1,
                        'tgl_kunjungan' => $data['tgl_kunjungan'],
                        'status_tiket' => 'Aktif',
                    ]);
                }
            });
        } catch (QueryException $e) {
            return back()->withInput()->with('pesan_error', PesanErrorService::dariException($e));
        }

        return redirect()->route('internal.transaksi.index')->with('pesan_sukses', 'Transaksi berhasil disimpan.');
    }

    public function edit(string $id)
    {
        $transaksi = DB::table('transaksi')->where('id_transaksi', $id)->first();

        if (! $transaksi) {
            abort(404);
        }

        if ($idReservasi = $this->reservasiTerkait($id)) {
            return redirect()->route('internal.transaksi.index')
                ->with('pesan_error', 'Transaksi '.$id.' adalah pelunasan reservasi '.$idReservasi.' dan hanya dapat diubah lewat menu Reservasi.');
        }

        $items = DB::table('detail_transaksi as d')
            ->join('layanan as l', 'l.id_layanan', '=', 'd.id_layanan')
            ->where('d.id_transaksi', $id)
            ->select('l.nama_layanan', 'd.jumlah', 'd.harga_satuan')
            ->get();

        return view('internal.transaksi.edit', [
            'transaksi' => $transaksi,
            'items' => $items,
            'pelangganList' => DB::table('pelanggan')->orderBy('nama')->get(),
            'metodeList' => $this->metodeList,
            'kanalList' => $this->kanalUntuk($id),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $transaksi = DB::table('transaksi')->where('id_transaksi', $id)->first();

        if (! $transaksi) {
            abort(404);
        }

        if ($idReservasi = $this->reservasiTerkait($id)) {
            return redirect()->route('internal.transaksi.index')
                ->with('pesan_error', 'Transaksi '.$id.' adalah pelunasan reservasi '.$idReservasi.' dan hanya dapat diubah lewat menu Reservasi.');
        }

        // Kanal Tiket.com hanya untuk transaksi yang berisi layanan Penginapan
        // ("Tiket.com hanya untuk penginapan"); transaksi tiket/paket biasa
        // dibatasi ke Loket/WhatsApp saja.
        $kanalValid = $this->kanalUntuk($id);

        $validator = Validator::make($request->all(), [
            'id_pelanggan' => 'required|string|exists:pelanggan,id_pelanggan',
            'metode_bayar' => 'required|in:'.implode(',', $this->metodeList),
            'kanal_pemesanan' => 'required|in:'.implode(',', $kanalValid),
        ], [
            'id_pelanggan.required' => 'Pelanggan wajib dipilih.',
            'metode_bayar.required' => 'Metode bayar wajib dipilih.',
            'kanal_pemesanan.required' => 'Kanal pemesanan wajib dipilih.',
            'kanal_pemesanan.in' => 'Kanal Tiket.com hanya untuk transaksi layanan penginapan.',
        ]);

        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        try {
            DB::table('transaksi')->where('id_transaksi', $id)->update($validator->validated());
        } catch (QueryException $e) {
            return back()->withInput()->with('pesan_error', PesanErrorService::dariException($e));
        }

        return redirect()->route('internal.transaksi.index')->with('pesan_sukses', 'Transaksi berhasil diperbarui.');
    }

    public function konfirmasiHapus(string $id)
    {
        $transaksi = DB::table('transaksi as t')
            ->join('pelanggan as p', 'p.id_pelanggan', '=', 't.id_pelanggan')
            ->where('t.id_transaksi', $id)
            ->select('t.*', 'p.nama as nama_pelanggan')
            ->first();

        if (! $transaksi) {
            abort(404);
        }

        if ($idReservasi = $this->reservasiTerkait($id)) {
            return redirect()->route('internal.transaksi.index')
                ->with('pesan_error', 'Transaksi '.$id.' adalah pelunasan reservasi '.$idReservasi.' dan tidak dapat dihapus dari sini.');
        }

        return view('internal.transaksi.hapus', compact('transaksi'));
    }

    public function destroy(string $id)
    {
        $transaksi = DB::table('transaksi')->where('id_transaksi', $id)->first();

        if (! $transaksi) {
            abort(404);
        }

        if ($idReservasi = $this->reservasiTerkait($id)) {
            return redirect()->route('internal.transaksi.index')
                ->with('pesan_error', 'Transaksi '.$id.' adalah pelunasan reservasi '.$idReservasi.' dan tidak dapat dihapus dari sini.');
        }

        try {
            DB::transaction(function () use ($id) {
                DB::table('tiket')->where('id_transaksi', $id)->delete();
                DB::table('detail_transaksi')->where('id_transaksi', $id)->delete();
                DB::table('transaksi')->where('id_transaksi', $id)->delete();
            });
        } catch (QueryException $e) {
            return back()->with('pesan_error', PesanErrorService::dariException($e));
        }

        return redirect()->route('internal.transaksi.index')->with('pesan_sukses', 'Transaksi berhasil dihapus.');
    }

    /**
     * Kode reservasi yang dilunasi oleh transaksi ini, atau null bila
     * transaksi ini bukan pelunasan reservasi penginapan.
     */
    protected function reservasiTerkait(string $idTransaksi): ?string
    {
        return DB::table('reservasi_penginapan')->where('id_transaksi', $idTransaksi)->value('id_reservasi');
    }

    /**
     * Kanal yang boleh dipilih untuk transaksi ini: Tiket.com hanya diizinkan
     * bila transaksi berisi layanan Penginapan (trigger DB hanya memeriksa
     * detail_transaksi, bukan tabel transaksi, saat kanal diubah di sini).
     */
    protected function kanalUntuk(string $idTransaksi): array
    {
        $adaPenginapan = DB::table('detail_transaksi as d')
            ->join('layanan as l', 'l.id_layanan', '=', 'd.id_layanan')
            ->where('d.id_transaksi', $idTransaksi)
            ->where('l.jenis_layanan', 'Penginapan')
            ->exists();

        return $adaPenginapan ? ['Loket', 'WhatsApp', 'Tiket.com'] : $this->kanalList;
    }

    /**
     * Daftarkan pelanggan baru (walk-in/OTS) saat petugas Ticketing
     * mendaftarkan pembeli langsung dari form Tambah Transaksi. Pembeli
     * paket ditandai grup (is_grup), mengikuti pola pembelian paket lewat
     * area publik (lihat PublikController::cariAtauBuatPelangganGrup).
     */
    protected function buatPelangganBaruOts(string $nama, string $noTelepon, bool $grup, ?string $namaRombongan): string
    {
        $id = IdService::next('pelanggan', 'id_pelanggan', 'P');

        DB::table('pelanggan')->insert([
            'id_pelanggan' => $id,
            'nama' => $nama,
            'no_telepon' => $noTelepon,
            'is_grup' => $grup,
            'is_tamu_penginapan' => false,
            'is_ots' => ! $grup,
            'nama_rombongan' => $grup ? (trim((string) $namaRombongan) !== '' ? $namaRombongan : $nama) : null,
        ]);

        return $id;
    }

    protected function daftarLayananTiketPaket()
    {
        return DB::table('layanan')
            ->whereIn('jenis_layanan', ['Tiket Masuk', 'Paket'])
            ->where('status_aktif', true)
            ->orderBy('jenis_layanan')
            ->orderBy('nama_layanan')
            ->get();
    }
}
