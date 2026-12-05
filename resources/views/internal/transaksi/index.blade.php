@extends('layouts.internal')

@section('judul', 'Transaksi')

@section('konten')
    <div class="page-head">
        <div>
            <div class="breadcrumb">Internal</div>
            <h1>Transaksi Tiket &amp; Paket</h1>
        </div>
        @if (session('peran') === 'tix')
            <a href="{{ route('internal.transaksi.create') }}" class="btn btn-primary">
                <svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg>
                Transaksi Baru
            </a>
        @endif
    </div>

    <form method="GET" action="{{ route('internal.transaksi.index') }}" class="toolbar">
        <div class="search">
            <svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg>
            <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari kode atau nama pelanggan..." aria-label="Cari transaksi" class="input">
        </div>
        <div class="row">
            <select name="status" aria-label="Filter status" onchange="this.form.submit()" class="input">
                <option value="">Semua status</option>
                @foreach ($statusFilterList as $value => $label)
                    <option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-outline btn-sm">Terapkan</button>
            @if ($cari !== '' || $statusFilter !== '')
                <a href="{{ route('internal.transaksi.index') }}" class="btn btn-ghost btn-sm">Reset</a>
            @endif
        </div>
    </form>

    <div class="table-wrap">
        <table class="table" id="tabel-transaksi">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Waktu</th>
                    <th>Kanal</th>
                    <th>Metode</th>
                    <th>Ringkasan Item</th>
                    <th>Total</th>
                    @if (session('peran') === 'tix')
                        <th class="actions">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $t)
                    <tr>
                        <td class="mono">{{ $t->id_transaksi }}</td>
                        <td>{{ $t->nama_pelanggan }}</td>
                        <td><x-tgl :tanggal="$t->waktu_transaksi" :waktu="true" /></td>
                        <td>{{ $t->kanal_pemesanan }}</td>
                        <td>{{ $t->metode_bayar }}</td>
                        <td>{{ $t->ringkasan }}</td>
                        <td class="num">Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                        @if (session('peran') === 'tix')
                            <td class="actions">
                                @if ($t->id_reservasi_pelunasan)
                                    <small class="hint">Pelunasan {{ $t->id_reservasi_pelunasan }}</small>
                                @else
                                    <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('internal.transaksi.edit', $t->id_transaksi) }}" aria-label="Ubah transaksi {{ $t->id_transaksi }}">
                                        <svg class="icon" aria-hidden="true"><use href="#i-pencil"></use></svg>
                                    </a>
                                    <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('internal.transaksi.konfirmasi_hapus', $t->id_transaksi) }}" aria-label="Hapus transaksi {{ $t->id_transaksi }}" style="color:var(--int-danger);">
                                        <svg class="icon" aria-hidden="true"><use href="#i-trash"></use></svg>
                                    </a>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="8">
                        <div class="empty">
                            <svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg>
                            <p>Belum ada data transaksi.</p>
                        </div>
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
