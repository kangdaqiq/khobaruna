<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? ('Leger Nilai ' . ($kelas->nama_kelas ?? '')) }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 10mm 12mm 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            color: #111827;
            background: #eef2f7;
            margin: 0;
            padding: 20px;
        }

        .toolbar {
            position: sticky;
            top: 12px;
            z-index: 50;
            max-width: 1120px;
            margin: 0 auto 16px auto;
            background: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            padding: 10px 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
        }

        .toolbar-title {
            font-size: 10.5pt;
            font-weight: 700;
            color: #1e293b;
        }

        .toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 13px;
            border-radius: 8px;
            font-size: 9pt;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #374151;
        }

        .btn:hover {
            background: #f3f4f6;
        }

        .btn-primary {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .sheet {
            max-width: 1120px;
            margin: 0 auto;
            background: #ffffff;
            padding: 14mm 12mm;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.1);
        }

        .doc-header {
            text-align: center;
            border-bottom: 2px solid #000000;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .doc-header h1 {
            margin: 0;
            font-size: 12.5pt;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .doc-header h2 {
            margin: 2px 0 0 0;
            font-size: 11pt;
            font-weight: 700;
            text-transform: uppercase;
        }

        .doc-header p {
            margin: 2px 0 0 0;
            font-size: 8.5pt;
            color: #374151;
        }

        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 8.5pt;
        }

        .meta-grid td {
            padding: 2px 4px;
            vertical-align: top;
        }

        table.leger-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
        }

        table.leger-table th,
        table.leger-table td {
            border: 1px solid #000000;
            padding: 3px 4px;
            vertical-align: middle;
        }

        table.leger-table thead th {
            background: #f1f5f9;
            font-weight: 700;
            text-align: center;
        }

        .mapel-head {
            font-size: 6.8pt;
            line-height: 1.15;
            min-width: 34px;
            max-width: 68px;
            word-wrap: break-word;
        }

        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .font-bold { font-weight: 700; }

        .below-kkm {
            color: #b91c1c;
            background: #fee2e2;
            font-weight: 700;
        }

        table.leger-table tfoot td {
            background: #f8fafc;
            font-weight: 700;
        }

        .sign-section {
            margin-top: 14px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 24px;
            page-break-inside: avoid;
            font-size: 9pt;
        }

        .sign-block {
            width: 240px;
            line-height: 1.35;
        }

        .signature-img-container {
            position: relative;
            width: 190px;
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            margin: 4px 0;
        }

        .signature-img-container img.sig-img {
            width: 170px;
            height: 64px;
            max-width: 170px;
            max-height: 64px;
            object-fit: contain;
            object-position: left center;
            position: relative;
            z-index: 2;
        }

        .signature-img-container img.stamp-img {
            position: absolute;
            width: 72px;
            height: 72px;
            max-width: 72px;
            max-height: 72px;
            left: -12px;
            top: 0;
            opacity: 0.85;
            object-fit: contain;
            z-index: 3;
            pointer-events: none;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
                margin: 0;
            }

            .no-print {
                display: none !important;
            }

            .sheet {
                max-width: none;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    @php
        $titimangsaTempat = $school->titimangsa_tempat ?: 'Tumijajar';
        $titimangsaTanggal = $school->titimangsa_tanggal
            ? \Carbon\Carbon::parse($school->titimangsa_tanggal)->locale('id')->isoFormat('DD MMMM Y')
            : \Carbon\Carbon::now()->locale('id')->isoFormat('DD MMMM Y');

        $headmasterName = $school->headmaster_name ?: 'Kepala Sekolah';
        $headmasterNip = $school->headmaster_nip;
        $headmasterSig = $school->headmaster_signature;
        $schoolStamp = $school->school_stamp;

        $waliNama = $waliKelas->nama ?? ($kelas->wali_kelas_nama ?: 'Wali Kelas');
        $waliNip = $waliKelas->nip ?? null;
        $waliSig = $waliKelas->signature ?? null;
    @endphp

    <div class="toolbar no-print">
        <div class="toolbar-title">
            Pratinjau Cetak Leger Nilai — {{ $kelas->nama_kelas }} ({{ $tahunAjaran }} · Semester {{ $semesterLabel }})
        </div>
        <div class="toolbar-actions">
            <a href="{{ route('rapor.leger', ['kelas_id' => $kelas->id, 'tahun_ajaran' => $tahunAjaran, 'semester' => $semester]) }}" class="btn">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
            <a href="{{ route('rapor.leger.export', ['kelas_id' => $kelas->id, 'tahun_ajaran' => $tahunAjaran, 'semester' => $semester]) }}" class="btn">
                <i class="fa-solid fa-file-excel"></i> Export Excel
            </a>
            <button type="button" onclick="toggleSignatureMode()" class="btn">
                <i class="fa-solid fa-signature"></i>
                <span id="sigBtnText">Mode: TTD Digital Aktif</span>
            </button>
            <button type="button" onclick="window.print()" class="btn btn-primary">
                <i class="fa-solid fa-print"></i> Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <div class="sheet">
        <div class="doc-header">
            <h1>LEGER NILAI PESERTA DIDIK</h1>
            <h2>{{ strtoupper($school->name ?? 'SEKOLAH') }}</h2>
            <p>
                {{ $school->address ?? '' }}
                @if($school->npsn) · NPSN: {{ $school->npsn }} @endif
            </p>
        </div>

        <table class="meta-grid">
            <tr>
                <td style="width: 12%;">Kelas / Rombel</td>
                <td style="width: 1%;">:</td>
                <td style="width: 37%; font-weight: 700;">{{ $kelas->nama_kelas }} (Tingkat {{ $kelas->tingkat }})</td>
                <td style="width: 14%;">Tahun Ajaran</td>
                <td style="width: 1%;">:</td>
                <td style="width: 35%; font-weight: 700;">{{ $tahunAjaran }}</td>
            </tr>
            <tr>
                <td>Wali Kelas</td>
                <td>:</td>
                <td>{{ $waliNama }}</td>
                <td>Semester / KKM</td>
                <td>:</td>
                <td>{{ $semesterLabel }} · KKM {{ number_format($summary['kkm'], 0) }}</td>
            </tr>
        </table>

        <table class="leger-table">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 24px;">No</th>
                    <th rowspan="2" style="width: 62px;">NIS</th>
                    <th rowspan="2" style="min-width: 130px;">Nama Peserta Didik</th>
                    <th rowspan="2" style="width: 22px;">L/P</th>
                    <th colspan="{{ max(1, $mapels->count()) }}">Nilai Akhir Mata Pelajaran</th>
                    <th rowspan="2" style="width: 40px;">Jumlah</th>
                    <th rowspan="2" style="width: 38px;">Rata²</th>
                    <th rowspan="2" style="width: 30px;">Rank</th>
                    <th colspan="3">Absensi</th>
                    @if($isGenap)
                        <th rowspan="2" style="width: 72px;">Ket.</th>
                    @endif
                </tr>
                <tr>
                    @forelse($mapels as $mapel)
                        <th class="mapel-head" title="{{ $mapel->nama_mapel }}">
                            {{ $mapel->kode_mapel ?: \Illuminate\Support\Str::limit($mapel->nama_mapel, 18, '') }}
                        </th>
                    @empty
                        <th>-</th>
                    @endforelse
                    <th style="width: 20px;">S</th>
                    <th style="width: 20px;">I</th>
                    <th style="width: 20px;">A</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $idx => $row)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center">{{ $row->siswa->nis ?? '-' }}</td>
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

                        <td class="text-center font-bold">{{ $row->mapel_terisi > 0 ? number_format($row->jumlah_nilai, 0) : '-' }}</td>
                        <td class="text-center font-bold">{{ $row->rata_rata !== null ? number_format($row->rata_rata, 2) : '-' }}</td>
                        <td class="text-center font-bold">{{ $row->peringkat ?? '-' }}</td>
                        <td class="text-center">{{ $row->sakit }}</td>
                        <td class="text-center">{{ $row->izin }}</td>
                        <td class="text-center">{{ $row->alpha }}</td>
                        @if($isGenap)
                            <td class="text-center">{{ $row->kenaikan_kelas ?? '-' }}</td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 10 + $mapels->count() + ($isGenap ? 1 : 0) }}" class="text-center" style="padding: 14px;">
                            Belum ada data peserta didik pada kelas ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($rows->isNotEmpty() && $mapels->isNotEmpty())
                @php $trail = 6 + ($isGenap ? 1 : 0); @endphp
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-left">Jumlah Nilai Mapel</td>
                        @foreach($mapels as $mapel)
                            @php $stat = $mapelStats[$mapel->id] ?? null; @endphp
                            <td class="text-center">{{ ($stat && $stat['filled_count'] > 0) ? number_format($stat['sum'], 0) : '-' }}</td>
                        @endforeach
                        <td colspan="{{ $trail }}"></td>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-left">Rata-rata Mapel</td>
                        @foreach($mapels as $mapel)
                            @php $stat = $mapelStats[$mapel->id] ?? null; @endphp
                            <td class="text-center">{{ ($stat && $stat['avg'] !== null) ? number_format($stat['avg'], 2) : '-' }}</td>
                        @endforeach
                        <td class="text-center">-</td>
                        <td class="text-center">{{ $summary['class_avg'] !== null ? number_format($summary['class_avg'], 2) : '-' }}</td>
                        <td colspan="{{ $trail - 2 }}"></td>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-left">Nilai Tertinggi</td>
                        @foreach($mapels as $mapel)
                            @php $stat = $mapelStats[$mapel->id] ?? null; @endphp
                            <td class="text-center">{{ ($stat && $stat['max'] !== null) ? number_format($stat['max'], 0) : '-' }}</td>
                        @endforeach
                        <td colspan="{{ $trail }}"></td>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-left">Nilai Terendah</td>
                        @foreach($mapels as $mapel)
                            @php $stat = $mapelStats[$mapel->id] ?? null; @endphp
                            <td class="text-center">{{ ($stat && $stat['min'] !== null) ? number_format($stat['min'], 0) : '-' }}</td>
                        @endforeach
                        <td colspan="{{ $trail }}"></td>
                    </tr>
                    <tr>
                        <td colspan="4" class="text-left">Tuntas (&ge; KKM {{ number_format($summary['kkm'], 0) }})</td>
                        @foreach($mapels as $mapel)
                            @php $stat = $mapelStats[$mapel->id] ?? null; @endphp
                            <td class="text-center">{{ ($stat && $stat['filled_count'] > 0) ? ($stat['tuntas_count'] . '/' . $stat['filled_count']) : '-' }}</td>
                        @endforeach
                        <td colspan="{{ $trail }}"></td>
                    </tr>
                </tfoot>
            @endif
        </table>

        @if($mapels->isNotEmpty())
            <div style="margin-top: 6px; font-size: 7.2pt; color: #4b5563;">
                <strong>Keterangan Mapel:</strong>
                @foreach($mapels as $m)
                    <span>{{ $m->kode_mapel ? ($m->kode_mapel . ' = ' . $m->nama_mapel) : $m->nama_mapel }}@if(!$loop->last); @endif</span>
                @endforeach
            </div>
        @endif

        <div class="sign-section">
            <div class="sign-block">
                <div>Mengetahui,</div>
                <div>Kepala Sekolah</div>
                <div class="signature-img-container">
                    @if($schoolStamp)
                        <img src="{{ asset($schoolStamp) }}" alt="Stempel Sekolah" class="stamp-img sig-digital">
                    @endif
                    @if($headmasterSig)
                        <img src="{{ asset($headmasterSig) }}" alt="TTD Kepala Sekolah" class="sig-img sig-digital">
                    @endif
                </div>
                <div style="font-weight: 700; text-decoration: underline;">{{ $headmasterName }}</div>
                <div>NIP. {{ ($headmasterNip && $headmasterNip !== '-') ? $headmasterNip : '-' }}</div>
            </div>

            <div class="sign-block">
                <div>{{ $titimangsaTempat }}, {{ $titimangsaTanggal }}</div>
                <div>Wali Kelas {{ $kelas->nama_kelas }}</div>
                <div class="signature-img-container">
                    @if($waliSig)
                        <img src="{{ asset($waliSig) }}" alt="TTD Wali Kelas" class="sig-img sig-digital">
                    @endif
                </div>
                <div style="font-weight: 700; text-decoration: underline;">{{ $waliNama }}</div>
                <div>NIP. {{ ($waliNip && $waliNip !== '-') ? $waliNip : '-' }}</div>
            </div>
        </div>
    </div>

    <script>
        let isDigital = true;
        function toggleSignatureMode() {
            isDigital = !isDigital;
            document.querySelectorAll('.sig-digital').forEach(el => {
                el.style.visibility = isDigital ? 'visible' : 'hidden';
            });
            const btnText = document.getElementById('sigBtnText');
            if (btnText) {
                btnText.textContent = isDigital ? 'Mode: TTD Digital Aktif' : 'Mode: Manual / Blank';
            }
        }
    </script>
</body>
</html>
