@php
    $filename = 'Leger_' . preg_replace('/[^A-Za-z0-9_-]+/', '_', $kelas->nama_kelas ?? 'Kelas') . '_Smt' . $semester . '.xls';
@endphp
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Leger Nilai {{ $kelas->nama_kelas }}</title>
    <style>
        table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 10pt; }
        th, td { border: 1px solid #000000; padding: 4px 6px; vertical-align: middle; }
        th { background-color: #e8eef5; font-weight: bold; text-align: center; }
        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .below-kkm { color: #b91c1c; background-color: #fee2e2; font-weight: bold; }
        .stat-row td { background-color: #f3f4f6; font-weight: bold; }
        .no-border td { border: none; padding: 2px 4px; }
    </style>
</head>
<body>
    <table class="no-border">
        <tr>
            <td colspan="{{ 9 + $mapels->count() + ($isGenap ? 1 : 0) }}" style="font-size: 13pt; font-weight: bold; text-align: center;">
                LEGER NILAI PESERTA DIDIK — {{ strtoupper($school->name ?? 'SEKOLAH') }}
            </td>
        </tr>
        <tr>
            <td colspan="3"><strong>Kelas / Rombel</strong></td>
            <td colspan="5">: {{ $kelas->nama_kelas }} (Tingkat {{ $kelas->tingkat }})</td>
            <td colspan="2"><strong>Tahun Ajaran</strong></td>
            <td colspan="{{ max(2, $mapels->count() - 1) }}">: {{ $tahunAjaran }}</td>
        </tr>
        <tr>
            <td colspan="3"><strong>Wali Kelas</strong></td>
            <td colspan="5">: {{ $waliKelas->nama ?? ($kelas->wali_kelas_nama ?: '-') }}</td>
            <td colspan="2"><strong>Semester / KKM</strong></td>
            <td colspan="{{ max(2, $mapels->count() - 1) }}">: {{ $semesterLabel }} / KKM {{ number_format($summary['kkm'], 0) }}</td>
        </tr>
    </table>
    <br>

    <table>
        <thead>
            <tr>
                <th rowspan="2">No</th>
                <th rowspan="2">NIS</th>
                <th rowspan="2">NISN</th>
                <th rowspan="2">Nama Peserta Didik</th>
                <th rowspan="2">L/P</th>
                <th colspan="{{ max(1, $mapels->count()) }}">Nilai Akhir Mata Pelajaran</th>
                <th rowspan="2">Jumlah</th>
                <th rowspan="2">Rata-rata</th>
                <th rowspan="2">Peringkat</th>
                <th colspan="3">Ketidakhadiran</th>
                @if($isGenap)
                    <th rowspan="2">Keterangan</th>
                @endif
            </tr>
            <tr>
                @forelse($mapels as $mapel)
                    <th>{{ $mapel->nama_mapel }}</th>
                @empty
                    <th>-</th>
                @endforelse
                <th>S</th>
                <th>I</th>
                <th>A</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $idx => $row)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center" style="mso-number-format:'\@';">{{ $row->siswa->nis ?? '-' }}</td>
                    <td class="text-center" style="mso-number-format:'\@';">{{ $row->siswa->nisn ?? '-' }}</td>
                    <td class="text-left">{{ $row->siswa->nama }}</td>
                    <td class="text-center">{{ $row->siswa->jenis_kelamin === 'P' ? 'P' : 'L' }}</td>

                    @forelse($mapels as $mapel)
                        @php
                            $cell = $row->scores[$mapel->id] ?? null;
                            $nilai = $cell['nilai_akhir'] ?? null;
                            $belowKkm = $cell['is_below_kkm'] ?? false;
                        @endphp
                        <td class="text-center {{ $belowKkm ? 'below-kkm' : '' }}">
                            {{ $nilai !== null ? number_format($nilai, 0) : '-' }}
                        </td>
                    @empty
                        <td class="text-center">-</td>
                    @endforelse

                    <td class="text-center"><strong>{{ $row->mapel_terisi > 0 ? number_format($row->jumlah_nilai, 0) : '-' }}</strong></td>
                    <td class="text-center"><strong>{{ $row->rata_rata !== null ? number_format($row->rata_rata, 2) : '-' }}</strong></td>
                    <td class="text-center"><strong>{{ $row->peringkat ?? '-' }}</strong></td>
                    <td class="text-center">{{ $row->sakit }}</td>
                    <td class="text-center">{{ $row->izin }}</td>
                    <td class="text-center">{{ $row->alpha }}</td>
                    @if($isGenap)
                        <td class="text-center">{{ $row->kenaikan_kelas ?? '-' }}</td>
                    @endif
                </tr>
            @endforeach

            @if($mapels->isNotEmpty())
                @php $trail = 6 + ($isGenap ? 1 : 0); @endphp
                <tr class="stat-row">
                    <td colspan="5" class="text-left">Jumlah Nilai Mapel</td>
                    @foreach($mapels as $mapel)
                        @php $stat = $mapelStats[$mapel->id] ?? null; @endphp
                        <td class="text-center">{{ ($stat && $stat['filled_count'] > 0) ? number_format($stat['sum'], 0) : '-' }}</td>
                    @endforeach
                    <td colspan="{{ $trail }}"></td>
                </tr>
                <tr class="stat-row">
                    <td colspan="5" class="text-left">Rata-rata Mapel</td>
                    @foreach($mapels as $mapel)
                        @php $stat = $mapelStats[$mapel->id] ?? null; @endphp
                        <td class="text-center">{{ ($stat && $stat['avg'] !== null) ? number_format($stat['avg'], 2) : '-' }}</td>
                    @endforeach
                    <td class="text-center">-</td>
                    <td class="text-center">{{ $summary['class_avg'] !== null ? number_format($summary['class_avg'], 2) : '-' }}</td>
                    <td colspan="{{ $trail - 2 }}"></td>
                </tr>
                <tr class="stat-row">
                    <td colspan="5" class="text-left">Nilai Tertinggi</td>
                    @foreach($mapels as $mapel)
                        @php $stat = $mapelStats[$mapel->id] ?? null; @endphp
                        <td class="text-center">{{ ($stat && $stat['max'] !== null) ? number_format($stat['max'], 0) : '-' }}</td>
                    @endforeach
                    <td colspan="{{ $trail }}"></td>
                </tr>
                <tr class="stat-row">
                    <td colspan="5" class="text-left">Nilai Terendah</td>
                    @foreach($mapels as $mapel)
                        @php $stat = $mapelStats[$mapel->id] ?? null; @endphp
                        <td class="text-center">{{ ($stat && $stat['min'] !== null) ? number_format($stat['min'], 0) : '-' }}</td>
                    @endforeach
                    <td colspan="{{ $trail }}"></td>
                </tr>
                <tr class="stat-row">
                    <td colspan="5" class="text-left">Siswa Tuntas (&ge; KKM {{ number_format($summary['kkm'], 0) }})</td>
                    @foreach($mapels as $mapel)
                        @php $stat = $mapelStats[$mapel->id] ?? null; @endphp
                        <td class="text-center">{{ ($stat && $stat['filled_count'] > 0) ? ($stat['tuntas_count'] . '/' . $stat['filled_count']) : '-' }}</td>
                    @endforeach
                    <td colspan="{{ $trail }}"></td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
