<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pelengkap Rapor - {{ $kelas->nama_kelas ?? 'Peserta Didik' }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 18mm 15mm 18mm;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #000;
            background-color: #f1f5f9;
            margin: 0;
            padding: 64px 0 30px 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Floating Toolbar */
        .print-toolbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: #1e293b;
            color: #fff;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            z-index: 999999;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            font-family: system-ui, -apple-system, sans-serif;
        }

        .print-btn {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s;
        }

        .print-btn:hover { background: #1d4ed8; }

        .secondary-btn {
            background: #475569;
            color: #fff;
            border: none;
            padding: 8px 14px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 12px;
            text-decoration: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s;
        }

        .secondary-btn:hover { background: #334155; }

        /* Lembar A4 */
        .page {
            width: 210mm;
            min-height: 297mm;
            padding: 16mm 18mm 16mm 18mm;
            margin: 16px auto;
            background: #fff;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            position: relative;
            page-break-after: always;
            break-after: page;
        }

        .page:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        /* Halaman 1: Cover */
        .cover-page {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            text-align: center;
            padding-top: 18mm;
            padding-bottom: 22mm;
        }

        .cover-logo-top {
            max-height: 155px;
            width: auto;
            object-fit: contain;
        }

        .cover-title {
            font-size: 16pt;
            font-weight: 700;
            letter-spacing: 0.4px;
            line-height: 1.55;
            margin-top: 14px;
            text-transform: uppercase;
        }

        .cover-logo-school {
            max-height: 165px;
            width: auto;
            object-fit: contain;
            margin: 18px auto;
        }

        .cover-student-section {
            width: 100%;
            max-width: 132mm;
            margin: 8px auto;
        }

        .cover-field-label {
            font-size: 12pt;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .cover-field-box {
            border: 1px solid #000;
            padding: 7px 14px;
            font-size: 12.5pt;
            font-weight: 700;
            min-height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 22px;
        }

        .cover-ministry {
            font-size: 13.5pt;
            font-weight: 700;
            line-height: 1.65;
            text-transform: uppercase;
            margin-top: 10px;
        }

        /* Halaman 2: Identitas Satuan Pendidikan */
        .doc-heading {
            text-align: center;
            font-size: 13.5pt;
            font-weight: 700;
            line-height: 1.5;
            text-transform: uppercase;
            margin: 4px 0 26px 0;
        }

        table.school-info-table {
            width: 94%;
            margin: 0 auto;
            border-collapse: collapse;
            font-size: 11.5pt;
        }

        table.school-info-table td {
            padding: 7px 4px;
            vertical-align: top;
        }

        /* Halaman 3: Identitas Murid */
        table.student-identity-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5pt;
            line-height: 1.42;
        }

        table.student-identity-table td {
            padding: 3.2px 2px;
            vertical-align: top;
        }

        .identity-bottom {
            margin-top: 26px;
            display: flex;
            align-items: flex-start;
            justify-content: flex-end;
            gap: 48px;
            padding-right: 12px;
        }

        .pas-foto-box {
            width: 30mm;
            height: 40mm;
            border: 1px solid #cbd5e1;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-top: 4px;
        }

        .pas-foto-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .kepsek-sign-block {
            width: 220px;
            font-size: 10.5pt;
            line-height: 1.35;
        }

        .signature-img-container {
            position: relative;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            margin: 2px 0;
        }

        .signature-img-container img.sig-img {
            max-height: 64px;
            max-width: 165px;
            object-fit: contain;
            position: relative;
            z-index: 2;
        }

        .signature-img-container img.stamp-img {
            position: absolute;
            height: 72px;
            width: 72px;
            left: -14px;
            top: -2px;
            opacity: 0.85;
            object-fit: contain;
            z-index: 1;
        }

        /* Halaman 4 & 5: Keterangan Pindah Sekolah */
        .mutasi-student-line {
            margin: 14px 0 18px 0;
            font-size: 11pt;
            display: flex;
            align-items: baseline;
            gap: 8px;
        }

        table.mutasi-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000;
            font-size: 10pt;
        }

        table.mutasi-table th,
        table.mutasi-table td {
            border: 1px solid #000;
            padding: 7px 8px;
            vertical-align: top;
        }

        table.mutasi-table th {
            text-align: center;
            font-weight: 700;
            vertical-align: middle;
        }

        .keluar-row td {
            height: 64mm;
        }

        .mutasi-sign-cell {
            font-size: 9.8pt;
            line-height: 1.45;
            padding: 10px 10px !important;
        }

        .dotted-line {
            display: inline-block;
            border-bottom: 1.2px dotted #000;
            min-width: 160px;
            height: 14px;
        }

        .masuk-row td {
            height: 67mm;
            padding: 10px 8px;
        }

        table.masuk-inner {
            width: 100%;
            border-collapse: collapse;
            font-size: 10pt;
        }

        table.masuk-inner td {
            border: none !important;
            height: auto !important;
            padding: 4px 2px !important;
            vertical-align: bottom;
        }

        .blank-line {
            display: block;
            width: 100%;
            border-bottom: 1px solid #000;
            height: 15px;
        }

        /* Media Print */
        @media print {
            body {
                background: #fff;
                padding: 0;
                margin: 0;
            }

            .print-toolbar,
            .no-print {
                display: none !important;
            }

            .page {
                width: 100%;
                min-height: 266mm;
                margin: 0;
                padding: 0;
                box-shadow: none;
                page-break-after: always;
                break-after: page;
            }

            .cover-page {
                min-height: 266mm;
                padding-top: 8mm;
                padding-bottom: 10mm;
            }

            .page:last-child {
                page-break-after: auto;
                break-after: auto;
            }
        }
    </style>
</head>
<body>

    <!-- Floating Toolbar -->
    <div class="print-toolbar no-print">
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <a href="{{ route('rapor.index', ['kelas_id' => $kelas->id ?? null]) }}" class="secondary-btn">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Menu Rapor
            </a>
            <span style="font-size: 13px; font-weight: 600;">
                <i class="fa-solid fa-book-open" style="margin-right: 6px; color: #38bdf8;"></i>
                Pelengkap Rapor: {{ $kelas->nama_kelas ?? 'Peserta Didik' }} ({{ $siswas->count() }} Peserta Didik &times; 5 Lembar)
            </span>
        </div>

        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <button type="button" onclick="toggleMutasiName()" id="toggleMutasiBtn" class="secondary-btn" title="Tampilkan atau kosongkan nama murid di lembar Pindah Sekolah">
                <i class="fa-solid fa-user-tag"></i>
                <span id="mutasiBtnText">Pindah Sekolah: Blank</span>
            </button>
            <button type="button" onclick="toggleSignatureMode()" id="toggleSigBtn" class="secondary-btn" title="Beralih antara TTD Digital dan Blank/Manual Pen">
                <i class="fa-solid fa-signature"></i>
                <span id="sigBtnText">TTD Digital: Aktif</span>
            </button>
            <button type="button" onclick="window.print()" class="print-btn">
                <i class="fa-solid fa-print"></i> Cetak / Simpan PDF (Ctrl + P)
            </button>
        </div>
    </div>

    @php
        $logoYayasan = $school->logo_yayasan ? asset($school->logo_yayasan) : asset('images/rapor/logo-yayasan.png');
        $logoSekolah = $school->logo ? asset($school->logo) : asset('images/rapor/logo-sekolah.png');

        $schoolNameDisplay = $school->name ?: 'SMKS ASSUNIYAH';
        $schoolNpsn = $school->npsn ?: '10809317';
        $schoolNisNssNds = $school->nis_nss_nds ?: '342121202008';
        $schoolAddress = $school->address ?: 'JL. RAYA WAY ABUNG 2';
        $schoolKelurahan = $school->kelurahan ?: 'Murni Jaya';
        $schoolKecamatan = $school->kecamatan ?: 'Kec. Tumijajar';
        $schoolKota = $school->kota_kabupaten ?: 'Kab. Tulang Bawang Barat';
        $schoolProvinsi = $school->provinsi ?: 'Prov. Lampung';
        $schoolWebsite = $school->website ?: 'http://www.smkastj.sch.id/';
        $schoolEmail = $school->email ?: 'smkassuniyah@gmail.com';

        $titimangsaTempat = $school->titimangsa_tempat ?: 'Tumijajar';
        $defaultTitimangsaTanggal = $school->titimangsa_tanggal
            ? \Carbon\Carbon::parse($school->titimangsa_tanggal)->locale('id')->isoFormat('DD MMMM Y')
            : '01 Juli 2024';

        $headmasterName = $school->headmaster_name ?: 'Mahsun, M.Pd.';
        $headmasterNip = $school->headmaster_nip;
        $headmasterSig = $school->headmaster_signature;
        $schoolStamp = $school->school_stamp;
    @endphp

    @foreach($siswas as $s)
        @php
            $nisStr = $s->nis ?: '-';
            $nisnStr = $s->nisn ?: '-';

            $tglLahirFormatted = '';
            if (!empty($s->tgl_lahir)) {
                try {
                    $tglLahirFormatted = \Carbon\Carbon::parse($s->tgl_lahir)->locale('id')->isoFormat('DD MMMM Y');
                } catch (\Throwable) {
                    $tglLahirFormatted = $s->tgl_lahir;
                }
            }
            $ttlParts = array_filter([
                $s->tempat_lahir ? strtoupper($s->tempat_lahir) : null,
                $tglLahirFormatted ?: null,
            ]);
            $ttlDisplay = implode(', ', $ttlParts);

            $diterimaTanggalStr = '';
            if (!empty($s->diterima_tanggal)) {
                try {
                    $diterimaTanggalStr = \Carbon\Carbon::parse($s->diterima_tanggal)->locale('id')->isoFormat('DD MMMM Y');
                } catch (\Throwable) {
                    $diterimaTanggalStr = (string) $s->diterima_tanggal;
                }
            }
            $tanggalIdentitas = $diterimaTanggalStr ?: $defaultTitimangsaTanggal;
        @endphp

        <!-- ========================================================== -->
        <!-- HALAMAN 1 : SAMPUL / COVER RAPOR                           -->
        <!-- ========================================================== -->
        <div class="page cover-page">
            <div>
                <img src="{{ $logoYayasan }}" alt="Logo Yayasan" class="cover-logo-top">
                <div class="cover-title">
                    SEKOLAH MENENGAH KEJURUAN<br>
                    ( SMK )
                </div>
            </div>

            <div>
                <img src="{{ $logoSekolah }}" alt="Logo Sekolah" class="cover-logo-school">
            </div>

            <div class="cover-student-section">
                <div class="cover-field-label">Nama Murid</div>
                <div class="cover-field-box">{{ strtoupper($s->nama) }}</div>

                <div class="cover-field-label">NISN / NIS</div>
                <div class="cover-field-box" style="margin-bottom: 0;">{{ $nisnStr }} / {{ $nisStr }}</div>
            </div>

            <div class="cover-ministry">
                KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH<br>
                REPUBLIK INDONESIA
            </div>
        </div>

        <!-- ========================================================== -->
        <!-- HALAMAN 2 : IDENTITAS SATUAN PENDIDIKAN (SEKOLAH)          -->
        <!-- ========================================================== -->
        <div class="page">
            <div class="doc-heading" style="margin-top: 8mm; margin-bottom: 12mm;">
                SEKOLAH MENENGAH KEJURUAN<br>
                ( SMK )
            </div>

            <table class="school-info-table">
                <tr>
                    <td style="width: 34%;">Nama Sekolah</td>
                    <td style="width: 4%;">:</td>
                    <td>{{ strtoupper($schoolNameDisplay) }}</td>
                </tr>
                <tr>
                    <td>NPSN</td>
                    <td>:</td>
                    <td>{{ $schoolNpsn }}</td>
                </tr>
                <tr>
                    <td>NIS/NSS/NDS</td>
                    <td>:</td>
                    <td>{{ $schoolNisNssNds }}</td>
                </tr>
                <tr>
                    <td>Alamat Sekolah</td>
                    <td>:</td>
                    <td>{{ $schoolAddress }}</td>
                </tr>
                <tr>
                    <td>Kelurahan / Desa</td>
                    <td>:</td>
                    <td>{{ $schoolKelurahan }}</td>
                </tr>
                <tr>
                    <td>Kecamatan</td>
                    <td>:</td>
                    <td>{{ $schoolKecamatan }}</td>
                </tr>
                <tr>
                    <td>Kota/Kabupaten</td>
                    <td>:</td>
                    <td>{{ $schoolKota }}</td>
                </tr>
                <tr>
                    <td>Provinsi</td>
                    <td>:</td>
                    <td>{{ $schoolProvinsi }}</td>
                </tr>
                <tr>
                    <td>Website</td>
                    <td>:</td>
                    <td>{{ $schoolWebsite }}</td>
                </tr>
                <tr>
                    <td>E-mail</td>
                    <td>:</td>
                    <td>{{ $schoolEmail }}</td>
                </tr>
            </table>
        </div>

        <!-- ========================================================== -->
        <!-- HALAMAN 3 : IDENTITAS MURID                                -->
        <!-- ========================================================== -->
        <div class="page">
            <div class="doc-heading" style="margin-top: 2mm; margin-bottom: 9mm;">
                IDENTITAS MURID
            </div>

            <table class="student-identity-table">
                <tr>
                    <td style="width: 28px;">1.</td>
                    <td style="width: 205px;">Nama Lengkap</td>
                    <td style="width: 14px;">:</td>
                    <td>{{ strtoupper($s->nama) }}</td>
                </tr>
                <tr>
                    <td>2.</td>
                    <td>Nomor Induk/NISN</td>
                    <td>:</td>
                    <td>{{ $nisStr }} / {{ $nisnStr }}</td>
                </tr>
                <tr>
                    <td>3.</td>
                    <td>Tempat, Tanggal Lahir</td>
                    <td>:</td>
                    <td>{{ $ttlDisplay }}</td>
                </tr>
                <tr>
                    <td>4.</td>
                    <td>Jenis Kelamin</td>
                    <td>:</td>
                    <td>{{ $s->jenis_kelamin ?: '' }}</td>
                </tr>
                <tr>
                    <td>5.</td>
                    <td>Agama</td>
                    <td>:</td>
                    <td>{{ $s->agama ?: '' }}</td>
                </tr>
                <tr>
                    <td>6.</td>
                    <td>Status dalam Keluarga</td>
                    <td>:</td>
                    <td>{{ $s->status_keluarga ?: '' }}</td>
                </tr>
                <tr>
                    <td>7.</td>
                    <td>Anak ke</td>
                    <td>:</td>
                    <td>{{ $s->anak_ke ?: '' }}</td>
                </tr>
                <tr>
                    <td>8.</td>
                    <td>Alamat Murid</td>
                    <td>:</td>
                    <td>{{ $s->alamat ?: '' }}</td>
                </tr>
                <tr>
                    <td>9.</td>
                    <td>Nomor Telepon Rumah</td>
                    <td>:</td>
                    <td>{{ $s->no_wa ?: '' }}</td>
                </tr>
                <tr>
                    <td>10.</td>
                    <td>Sekolah Asal</td>
                    <td>:</td>
                    <td>{{ $s->sekolah_asal ?: '' }}</td>
                </tr>
                <tr>
                    <td>11.</td>
                    <td>Diterima di sekolah ini</td>
                    <td>:</td>
                    <td></td>
                </tr>
                <tr>
                    <td></td>
                    <td>Di kelas</td>
                    <td>:</td>
                    <td>{{ $s->diterima_di_kelas ?: '' }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td>Pada tanggal</td>
                    <td>:</td>
                    <td>{{ $diterimaTanggalStr }}</td>
                </tr>
                <tr>
                    <td>12.</td>
                    <td>Nama Orang Tua</td>
                    <td></td>
                    <td></td>
                </tr>
                <tr>
                    <td></td>
                    <td>a. Ayah</td>
                    <td>:</td>
                    <td>{{ $s->nama_ayah ? strtoupper($s->nama_ayah) : '' }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td>b. Ibu</td>
                    <td>:</td>
                    <td>{{ $s->nama_ibu ? strtoupper($s->nama_ibu) : '' }}</td>
                </tr>
                <tr>
                    <td>13.</td>
                    <td>Alamat Orang Tua</td>
                    <td>:</td>
                    <td>{{ $s->alamat_ortu ?: '' }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td>Nomor Telepon Rumah</td>
                    <td>:</td>
                    <td>{{ $s->wa_ortu ?: '' }}</td>
                </tr>
                <tr>
                    <td>14.</td>
                    <td>Pekerjaan Orang Tua :</td>
                    <td></td>
                    <td></td>
                </tr>
                <tr>
                    <td></td>
                    <td>a. Ayah</td>
                    <td>:</td>
                    <td>{{ $s->pekerjaan_ayah ?: '' }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td>b. Ibu</td>
                    <td>:</td>
                    <td>{{ $s->pekerjaan_ibu ?: '' }}</td>
                </tr>
                <tr>
                    <td>15.</td>
                    <td>Nama Wali Siswa</td>
                    <td>:</td>
                    <td>{{ $s->nama_wali ? strtoupper($s->nama_wali) : '' }}</td>
                </tr>
                <tr>
                    <td>16.</td>
                    <td>Alamat Wali Murid</td>
                    <td>:</td>
                    <td>{{ $s->alamat_wali ?: '' }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td style="padding-top: 10px;">Nomor Telepon Rumah</td>
                    <td style="padding-top: 10px;">:</td>
                    <td style="padding-top: 10px;">{{ $s->telp_wali ?: '' }}</td>
                </tr>
                <tr>
                    <td>17.</td>
                    <td>Pekerjaan Wali Murid</td>
                    <td>:</td>
                    <td>{{ $s->pekerjaan_wali ?: '' }}</td>
                </tr>
            </table>

            <!-- Pas Foto 3x4 & TTD Kepala Sekolah -->
            <div class="identity-bottom">
                <div class="pas-foto-box">
                    @if($s->foto)
                        <img src="{{ asset($s->foto) }}" alt="Foto {{ $s->nama }}">
                    @else
                        <svg viewBox="0 0 120 150" width="100%" height="100%" xmlns="http://www.w3.org/2000/svg">
                            <rect width="120" height="150" fill="#ffffff" />
                            <circle cx="60" cy="48" r="24" fill="#9ca3af" />
                            <path d="M18 148 C18 106 36 86 60 86 C84 86 102 106 102 148 Z" fill="#9ca3af" />
                        </svg>
                    @endif
                </div>

                <div class="kepsek-sign-block">
                    <div>{{ $titimangsaTempat }}, {{ $tanggalIdentitas }}</div>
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
                    <div style="font-weight: 700;">NIP. {{ ($headmasterNip && $headmasterNip !== '-') ? $headmasterNip : '' }}</div>
                </div>
            </div>
        </div>

        <!-- ========================================================== -->
        <!-- HALAMAN 4 : KETERANGAN PINDAH SEKOLAH (KELUAR)             -->
        <!-- ========================================================== -->
        <div class="page">
            <div class="doc-heading" style="margin-top: 2mm; margin-bottom: 8mm;">
                KETERANGAN PINDAH SEKOLAH
            </div>

            <div class="mutasi-student-line">
                <span style="min-width: 130px;">Nama Murid</span>
                <span>:</span>
                <span class="mutasi-name-blank">....................................................................</span>
                <span class="mutasi-name-filled" style="display: none; font-weight: 700;">{{ strtoupper($s->nama) }}</span>
            </div>

            <table class="mutasi-table">
                <thead>
                    <tr>
                        <th colspan="4" style="padding: 8px;">KELUAR</th>
                    </tr>
                    <tr>
                        <th style="width: 15%;">Tanggal</th>
                        <th style="width: 18%;">Kelas yang ditinggalkan</th>
                        <th style="width: 30%;">Sebab-sebab Keluar atau Atas Permintaan (Tertulis)</th>
                        <th style="width: 37%;">Tanda Tangan Kepala Sekolah, Stempel Sekolah, dan Tanda Tangan Orang Tua/Wali</th>
                    </tr>
                </thead>
                <tbody>
                    @for($row = 0; $row < 3; $row++)
                        <tr class="keluar-row">
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="mutasi-sign-cell">
                                <div>.................................., ................</div>
                                <div>Kepala Sekolah,</div>
                                <div style="height: 46px;"></div>
                                <div>...........................................................</div>
                                <div style="height: 16px;"></div>
                                <div>Orang Tua/Wali,</div>
                                <div style="height: 46px;"></div>
                                <div>...........................................................</div>
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        <!-- ========================================================== -->
        <!-- HALAMAN 5 : KETERANGAN PINDAH SEKOLAH (MASUK)              -->
        <!-- ========================================================== -->
        <div class="page">
            <div class="doc-heading" style="margin-top: 2mm; margin-bottom: 8mm;">
                KETERANGAN PINDAH SEKOLAH
            </div>

            <div class="mutasi-student-line">
                <span style="min-width: 130px;">Nama Murid</span>
                <span>:</span>
                <span class="mutasi-name-blank">....................................................................</span>
                <span class="mutasi-name-filled" style="display: none; font-weight: 700;">{{ strtoupper($s->nama) }}</span>
            </div>

            <table class="mutasi-table">
                <thead>
                    <tr>
                        <th style="width: 7%; padding: 8px;">NO</th>
                        <th colspan="3" style="padding: 8px;">MASUK</th>
                    </tr>
                </thead>
                <tbody>
                    @for($row = 0; $row < 3; $row++)
                        <tr class="masuk-row">
                            <td style="text-align: center;">
                                <table class="masuk-inner">
                                    <tr><td style="text-align: center;">1.</td></tr>
                                    <tr><td style="text-align: center;">2.</td></tr>
                                    <tr><td style="text-align: center;">3.</td></tr>
                                    <tr><td style="text-align: center;">4.</td></tr>
                                    <tr><td>&nbsp;</td></tr>
                                    <tr><td>&nbsp;</td></tr>
                                    <tr><td style="text-align: center;">5.</td></tr>
                                </table>
                            </td>
                            <td style="width: 30%;">
                                <table class="masuk-inner">
                                    <tr><td>{{ $row === 0 ? 'Nama Siswa' : 'Nama Murid' }}</td></tr>
                                    <tr><td>Nomor Induk</td></tr>
                                    <tr><td>Nama Sekolah</td></tr>
                                    <tr><td>Masuk di Sekolah ini:</td></tr>
                                    <tr><td style="padding-left: 10px !important;">a. Tanggal</td></tr>
                                    <tr><td style="padding-left: 10px !important;">b. Di Kelas</td></tr>
                                    <tr><td>Tahun Ajaran</td></tr>
                                </table>
                            </td>
                            <td style="width: 31%;">
                                <table class="masuk-inner">
                                    <tr><td><span class="blank-line"></span></td></tr>
                                    <tr><td><span class="blank-line"></span></td></tr>
                                    <tr><td><span class="blank-line"></span></td></tr>
                                    <tr><td>&nbsp;</td></tr>
                                    <tr><td><span class="blank-line"></span></td></tr>
                                    <tr><td><span class="blank-line"></span></td></tr>
                                    <tr><td><span class="blank-line"></span></td></tr>
                                </table>
                            </td>
                            <td class="mutasi-sign-cell" style="width: 32%;">
                                <div>..............................., ..............</div>
                                <div style="margin-top: 6px;">Kepala Sekolah,</div>
                                <div style="height: 82px;"></div>
                                <div>...................................................</div>
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
    @endforeach

    <script>
        let isDigital = true;
        function toggleSignatureMode() {
            isDigital = !isDigital;
            document.querySelectorAll('.sig-digital').forEach(el => {
                el.style.visibility = isDigital ? 'visible' : 'hidden';
            });
            const btnText = document.getElementById('sigBtnText');
            if (btnText) {
                btnText.textContent = isDigital ? 'TTD Digital: Aktif' : 'TTD Digital: Manual / Blank';
            }
        }

        let showMutasiName = false;
        function toggleMutasiName() {
            showMutasiName = !showMutasiName;
            document.querySelectorAll('.mutasi-name-blank').forEach(el => {
                el.style.display = showMutasiName ? 'none' : 'inline';
            });
            document.querySelectorAll('.mutasi-name-filled').forEach(el => {
                el.style.display = showMutasiName ? 'inline' : 'none';
            });
            const btnText = document.getElementById('mutasiBtnText');
            if (btnText) {
                btnText.textContent = showMutasiName ? 'Pindah Sekolah: Terisi Nama' : 'Pindah Sekolah: Blank';
            }
        }
    </script>
</body>
</html>
