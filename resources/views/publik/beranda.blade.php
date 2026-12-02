@extends('layouts.publik')

@section('judul', 'Sevillage Puncak')

@section('konten')
    <section class="hero">
        <div class="container">
            <div class="stack">
                <span class="eyebrow">Taman Wisata Alam Puncak</span>
                <h1>Liburan tenang di antara <span class="hl">kabut &amp; kebun kopi</span> Sevillage</h1>
                <p class="hero-lead">Penginapan glamping, wahana seru, tiket masuk, dan paket wisata rombongan - semua bisa dipesan sendiri lewat halaman ini.</p>

                <div class="row">
                    <a href="{{ route('publik.pesan') }}" class="btn btn-primary">
                        Pesan Penginapan
                        <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
                    </a>
                    <a href="{{ route('publik.tiket') }}" class="btn btn-secondary">Beli Tiket Wisata</a>
                </div>

                <div class="stats-inline">
                    <div><b>{{ $statJumlahUnit }}</b><span>Unit penginapan</span></div>
                    <div><b>{{ $statTiketAktif }}</b><span>Tiket aktif</span></div>
                    <div><b>{{ $statPaket }}</b><span>Paket wisata</span></div>
                </div>
            </div>

            <form class="quick-book" method="GET" action="{{ route('publik.pesan') }}">
                <h3 style="margin-bottom:var(--s-4);">
                    <svg class="icon" aria-hidden="true" style="vertical-align:-4px; color:var(--teal);"><use href="#i-calendar-check"></use></svg>
                    Cari &amp; Pesan Cepat
                </h3>
                <div class="stack">
                    <div class="field">
                        <label for="qb-tipe">Tipe Penginapan</label>
                        <select id="qb-tipe" name="tipe">
                            <option value="">-- Semua tipe --</option>
                            @foreach ($tipePenginapan as $t)
                                <option value="{{ $t->id_layanan }}">{{ $t->nama_layanan }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="field" style="flex:1; min-width:140px;">
                            <label for="qb-checkin">Check-in</label>
                            <input type="date" id="qb-checkin" name="checkin">
                        </div>
                        <div class="field" style="flex:1; min-width:140px;">
                            <label for="qb-checkout">Check-out</label>
                            <input type="date" id="qb-checkout" name="checkout">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-accent btn-block">Cari Ketersediaan</button>
                </div>
            </form>
        </div>
    </section>

    <div class="container">
        <section class="section">
            <div class="section-head">
                <span class="eyebrow">Menginap</span>
                <h2>Tipe Penginapan</h2>
                <p class="text-muted">Unit dipilihkan otomatis sesuai ketersediaan saat Anda memesan.</p>
            </div>

            <div class="grid grid-3">
                @forelse ($tipePenginapan as $t)
                    <article class="card card-hover relative">
                        <div class="card-media" aria-hidden="true"></div>
                        <h3 class="card-title">{{ $t->nama_layanan }}</h3>
                        <div class="row text-sm text-muted">
                            <svg class="icon" aria-hidden="true" style="width:16px;height:16px;"><use href="#i-users"></use></svg>
                            Kapasitas {{ $t->kapasitas }} orang
                        </div>

                        @if ($t->fasilitas->count())
                            <ul class="chips">
                                @foreach ($t->fasilitas->take(4) as $f)
                                    <li class="chip">{{ $f }}</li>
                                @endforeach
                                @if ($t->fasilitas->count() > 4)
                                    <li class="chip chip-pink">+{{ $t->fasilitas->count() - 4 }} lainnya</li>
                                @endif
                            </ul>
                        @endif

                        <div class="card-foot">
                            <div>
                                <span class="price">Rp {{ number_format($t->tarif_weekday ?? 0, 0, ',', '.') }}</span>
                                @if (($t->tarif_weekend ?? 0) !== ($t->tarif_weekday ?? 0))
                                    <div class="text-sm text-muted">Weekend Rp {{ number_format($t->tarif_weekend ?? 0, 0, ',', '.') }}/malam</div>
                                @endif
                            </div>
                            <a href="{{ route('publik.pesan', ['tipe' => $t->id_layanan]) }}" class="btn btn-outline btn-sm">Pesan</a>
                        </div>
                    </article>
                @empty
                    <div class="empty">
                        <svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg>
                        <p>Belum ada data tipe penginapan.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="section">
            <div class="section-head">
                <span class="eyebrow">Masuk Kawasan</span>
                <h2>Tiket Masuk</h2>
            </div>

            <div class="grid grid-4">
                @forelse ($tiketMasuk as $t)
                    <article class="card card-hover">
                        <div class="card-media" aria-hidden="true" style="aspect-ratio:16/9;">
                            <svg class="icon" aria-hidden="true" style="width:32px;height:32px;position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);color:var(--teal);"><use href="#i-ticket"></use></svg>
                        </div>
                        <h3 class="card-title">{{ $t->nama_layanan }}</h3>
                        <div class="card-foot" style="border-top:none; margin-top:var(--s-2); padding-top:0;">
                            <div>
                                <span class="price">Rp {{ number_format($t->tarif_weekday ?? 0, 0, ',', '.') }}</span>
                                @if (($t->tarif_weekend ?? 0) !== ($t->tarif_weekday ?? 0))
                                    <div class="text-sm text-muted">Weekend Rp {{ number_format($t->tarif_weekend ?? 0, 0, ',', '.') }}</div>
                                @endif
                            </div>
                        </div>
                        <a href="{{ route('publik.tiket', ['layanan' => $t->id_layanan]) }}" class="btn btn-primary btn-block" style="margin-top:var(--s-3);">Beli</a>
                    </article>
                @empty
                    <div class="empty">
                        <svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg>
                        <p>Belum ada data tiket masuk.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="section">
            <div class="section-head">
                <span class="eyebrow">Rombongan</span>
                <h2>Paket Wisata</h2>
                <p class="text-muted">Harga per orang, minimal 20 peserta.</p>
            </div>

            <div class="grid grid-3">
                @forelse ($paket as $p)
                    <article class="card card-hover relative">
                        <span class="ribbon">Min {{ $p->min_pax }} orang</span>
                        <div class="card-media" aria-hidden="true">
                            <svg class="icon" aria-hidden="true" style="width:36px;height:36px;position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);color:var(--pink-ink);"><use href="#i-package"></use></svg>
                        </div>
                        <h3 class="card-title">{{ $p->nama_layanan }}</h3>
                        <ul class="chips">
                            <li class="chip chip-pink">{{ $p->kategori_paket }}</li>
                            <li class="chip">{{ $p->jumlah_wahana }} wahana</li>
                        </ul>
                        <div class="card-foot">
                            <div>
                                <span class="price">Rp {{ number_format($p->tarif_weekday ?? 0, 0, ',', '.') }}<small> /orang</small></span>
                                @if (($p->tarif_weekend ?? 0) !== ($p->tarif_weekday ?? 0))
                                    <div class="text-sm text-muted">Weekend Rp {{ number_format($p->tarif_weekend ?? 0, 0, ',', '.') }}/orang</div>
                                @endif
                            </div>
                            <a href="{{ route('publik.tiket', ['layanan' => $p->id_layanan]) }}" class="btn btn-outline btn-sm">Pesan</a>
                        </div>
                    </article>
                @empty
                    <div class="empty">
                        <svg class="icon" aria-hidden="true"><use href="#i-inbox"></use></svg>
                        <p>Belum ada data paket wisata.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
