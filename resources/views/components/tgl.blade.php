@props(['tanggal', 'waktu' => false])
@php
    $bulanId = ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'Mei', '06' => 'Jun',
                '07' => 'Jul', '08' => 'Agu', '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'];
    $d = $tanggal ? \Carbon\Carbon::parse($tanggal) : null;
    $teks = '';
    if ($d) {
        $teks = $d->format('d') . ' ' . $bulanId[$d->format('m')] . ' ' . $d->format('Y');
        if ($waktu) {
            $teks .= ', ' . $d->format('H:i');
        }
    }
@endphp
{{ $teks }}
