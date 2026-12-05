@extends('layouts.internal')

@section('judul', 'Reservasi Penginapan')

@section('konten')
    <div class="page-head">
        <div>
            <div class="breadcrumb">Internal</div>
            <h1>Reservasi Penginapan</h1>
        </div>
        @if (session('peran') === 'fo')
            <a href="{{ route('internal.reservasi.create') }}" class="btn btn-primary">
                <svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg>
                Tambah Reservasi
            </a>
        @endif
    </div>

    <form method="GET" action="{{ route('internal.reservasi.index') }}" class="toolbar">
        <div class="search">
            <svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg>
            <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari kode atau nama pelanggan..." aria-label="Cari reservasi" class="input">
        </div>
        <div class="row">
            <select name="status" aria-label="Filter status" onchange="this.form.submit()" class="input">
                <option value="">Semua status</option>
                @foreach ($statusList as $s)
                    <option value="{{ $s }}" @selected($statusFilter === $s)>{{ $s }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-outline btn-sm">Terapkan</button>
            @if ($cari !== '' || $statusFilter !== '')
                <a href="{{ route('internal.reservasi.index') }}" class="btn btn-ghost btn-sm">Reset</a>
            @endif
        </div>
    </form>

    <div class="table-wrap">
        <table class="table" id="tabel-reservasi">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Unit</th>
                    <th>Check-in</th>
                    <th>Check-out</th>
                    <th>Malam</th>
                    <th>Tamu</th>
                    <th>Status</th>
                    @if (session('peran') === 'fo')
                        <th class="actions">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $r)
                    <tr>
                        <td class="mono">{{ $r->id_reservasi }}</td>
                        <td>{{ $r->nama_pelanggan }}</td>
                        <td>{{ $r->nama_layanan }} #{{ $r->no_unit }}</td>
                        <td><x-tgl :tanggal="$r->tgl_check_in" /></td>
                        <td><x-tgl :tanggal="$r->tgl_check_out" /></td>
                        <td class="num">{{ $r->lama_menginap }}</td>
                        <td class="num">{{ $r->jumlah_tamu }}</td>
                        <td>@include('partials.badge-status', ['status' => $r->status_reservasi])</td>
                        @if (session('peran') === 'fo')
                            <td class="actions">
                                <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('internal.reservasi.edit', $r->id_reservasi) }}" aria-label="Ubah reservasi {{ $r->id_reservasi }}">
                                    <svg class="icon" aria-hidden="true"><use href="#i-pencil"></use></svg>
                                </a>
                                <a class="btn btn-ghost btn-icon btn-sm" href="{{ route('internal.reservasi.konfirmasi_hapus', $r->id_reservasi) }}" aria-label="Hapus reservasi {{ $r->id_reservasi }}" style="color:var(--int-danger);">
                                    <svg class="icon" aria-hidden="true"><use href="#i-trash"></use></svg>
                                </a>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="9">
                        <div class="empty">
                            <svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg>
                            <p>Belum ada data reservasi.</p>
                        </div>
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
