<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Surat Penerimaan Magang - #{{ $application->id }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin-top: 1.2cm;
            margin-bottom: 1.2cm;
            margin-left: 2cm;
            margin-right: 2cm;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            line-height: 1.35;
            color: #000;
            margin: 0;
            padding: 0;
        }

        /* Kop Surat */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2px;
        }

        .kop-logo {
            width: 85px;
            vertical-align: middle;
            text-align: center;
        }

        .kop-logo img {
            width: 78px;
            height: auto;
        }

        .kop-text {
            text-align: center;
            vertical-align: middle;
            padding-right: 15px;
        }

        .kop-text .pemkab {
            font-size: 13pt;
            letter-spacing: 2.5px;
            margin: 0 0 2px 0;
            font-weight: normal;
        }

        .kop-text .nama-dinas {
            font-size: 15pt;
            font-weight: bold;
            margin: 2px 0;
            letter-spacing: 0.5px;
        }

        .kop-text .alamat-dinas {
            font-size: 8.5pt;
            margin: 1px 0;
            color: #111;
        }

        .garis-kop {
            border-top: 3.5px solid #000;
            margin-top: 4px;
            margin-bottom: 16px;
        }

        /* Tanggal */
        .tgl-surat {
            text-align: right;
            font-size: 10pt;
            margin-bottom: 14px;
        }

        /* Nomor, Lampiran, Perihal */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10pt;
            margin-bottom: 16px;
        }

        .meta-table td {
            vertical-align: top;
            padding: 1.5px 0;
        }

        /* Tujuan Surat */
        .tujuan-surat {
            margin-bottom: 16px;
            font-size: 10pt;
            line-height: 1.4;
        }

        .content-body {
            text-align: justify;
            line-height: 1.45;
            margin-bottom: 14px;
            font-size: 10pt;
        }

        /* Tabel Peserta */
        .peserta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10pt;
            margin-top: 10px;
            margin-bottom: 16px;
        }

        .peserta-table th, .peserta-table td {
            border: 1px solid #000;
            padding: 5px 8px;
            vertical-align: middle;
        }

        .peserta-table th {
            font-weight: normal;
            text-align: center;
            background-color: #ffffff;
        }

        .peserta-table td.center {
            text-align: center;
        }

        /* TTE Container */
        .tte-container {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        .tte-container td {
            vertical-align: top;
        }
    </style>
</head>

<body>
    @php
        $logoBase64 = null;
        $logoPath = public_path('assets/certificate/lambang_kabupaten_bogor.png');
        if (!file_exists($logoPath)) {
            $logoPath = public_path('images/logo_bogor.png');
        }
        if (!file_exists($logoPath)) {
            $logoPath = public_path('assets/logo_diskominfo_bogorkab.png');
        }
        if(file_exists($logoPath)) {
            $type = pathinfo($logoPath, PATHINFO_EXTENSION);
            $data = file_get_contents($logoPath);
            $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
        }

        $tteBadgeBase64 = null;
        $tteBadgePath = public_path('assets/images/tte_badge_diskominfo.png');
        if(file_exists($tteBadgePath)) {
            $data = file_get_contents($tteBadgePath);
            $tteBadgeBase64 = 'data:image/png;base64,' . base64_encode($data);
        }

        $isGroup = isset($pesertaList) && count($pesertaList) > 0;
        if (!$isGroup) {
            $pesertaList = [
                [
                    'name' => $application->user->name ?? 'Peserta Magang',
                    'nim' => $application->user->nim ?? '-',
                    'asal_instansi' => $application->user->asal_instansi ?? ($application->permohonanLayanan->asal_instansi ?? 'Universitas Pakuan'),
                    'program_studi' => $application->user->program_studi ?? 'Teknik Informatika',
                ]
            ];
        }

        $firstP = $pesertaList[0];
        $asalInstansi = is_array($firstP) ? ($firstP['asal_instansi'] ?? 'Universitas Pakuan') : ($firstP->asal_instansi ?? 'Universitas Pakuan');
        $lowerInstansi = strtolower(trim($asalInstansi));

        // Format Tujuan Surat (Yth)
        if (str_contains($lowerInstansi, 'sekolah') || str_contains($lowerInstansi, 'smk') || str_contains($lowerInstansi, 'sma')) {
            $ythPimpinan = str_starts_with($lowerInstansi, 'kepala') ? $asalInstansi : 'Kepala ' . $asalInstansi;
        } elseif (str_contains($lowerInstansi, 'fakultas')) {
            $ythPimpinan = 'Dekan ' . $asalInstansi;
        } elseif (str_contains($lowerInstansi, 'pakuan')) {
            $ythPimpinan = 'Dekan Universitas Pakuan FMIPA';
        } elseif (str_contains($lowerInstansi, 'universitas') || str_contains($lowerInstansi, 'institut') || str_contains($lowerInstansi, 'politeknik')) {
            $ythPimpinan = 'Dekan ' . $asalInstansi;
        } else {
            $ythPimpinan = 'Pimpinan ' . $asalInstansi;
        }

        $tglMulaiPdf = $application->tanggal_mulai ?? $application->permohonanLayanan?->tanggal_mulai ?? $application->user?->tanggal_mulai_magang ?? '2026-07-27';
        $tglSelesaiPdf = $application->tanggal_selesai ?? $application->permohonanLayanan?->tanggal_selesai ?? $application->user?->tanggal_selesai_magang ?? '2026-10-27';

        $tglSuratFormatted = \Carbon\Carbon::parse($tglMulaiPdf)->translatedFormat('d F Y');
        $tglMulaiFormatted = \Carbon\Carbon::parse($tglMulaiPdf)->translatedFormat('d F Y');
        $tglSelesaiFormatted = \Carbon\Carbon::parse($tglSelesaiPdf)->translatedFormat('d F Y');

        $nomorSuratDinas = '';

        $nomorPengantar = $application->permohonanLayanan?->nomor_surat_pengantar ?: '1832/D/FMIPA-UP/VII/2026';
        $tglPengantar = '20 Juli 2026';

        $namaBidang = !empty($bidangNama) ? $bidangNama : ($application->bidang?->name ?? 'Bidang Aplikasi Informatika');
    @endphp

    <div>
        <!-- KOP SURAT RESMI DISKOMINFO -->
        <table class="kop-table">
            <tr>
                <td class="kop-logo">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="Logo Kab. Bogor">
                    @endif
                </td>
                <td class="kop-text">
                    <div class="pemkab">P E M E R I N T A H &nbsp; K A B U P A T E N &nbsp; B O G O R</div>
                    <div class="nama-dinas">DINAS KOMUNIKASI DAN INFORMATIKA</div>
                    <div class="alamat-dinas">Jl. Tegar Beriman, Cibinong, Bogor, Jawa Barat - 16914</div>
                    <div class="alamat-dinas">Telp. 021-8758605 Fax. 021-8758605</div>
                    <div class="alamat-dinas">Laman : <span style="text-decoration: underline; color: #0000ee;">diskominfo.bogorkab.go.id</span>, Pos-el : <span style="text-decoration: underline; color: #0000ee;">diskominfo@bogorkab.go.id</span></div>
                </td>
            </tr>
        </table>
        <div class="garis-kop"></div>

        <!-- TANGGAL SURAT -->
        <div class="tgl-surat">
            Cibinong, {{ $tglSuratFormatted }}
        </div>

        <!-- NOMOR, LAMPIRAN, PERIHAL -->
        <table class="meta-table">
            <tr>
                <td style="width: 75px;">Nomor</td>
                <td style="width: 15px; text-align: center;">:</td>
                <td>{{ $nomorSuratDinas }}</td>
            </tr>
            <tr>
                <td>Lampiran</td>
                <td style="text-align: center;">:</td>
                <td>-</td>
            </tr>
            <tr>
                <td>Perihal</td>
                <td style="text-align: center;">:</td>
                <td>Perizinan Magang</td>
            </tr>
        </table>

        <!-- TUJUAN SURAT -->
        <div class="tujuan-surat">
            Yth; <strong>{{ $ythPimpinan }}</strong><br>
            Jalan Pakuan P.O. BOX 452
        </div>

        <!-- PARAGRAF PEMBUKA -->
        <div class="content-body">
            Menindaklanjuti Surat dari {{ $asalInstansi }} , Nomor: {{ $nomorPengantar }}, Tanggal: {{ $tglPengantar }}, Perihal : Permohonan Izin Magang, dengan ini disampaikan bahwa pada prinsipnya kami tidak keberatan kepada nama sebagai berikut:
        </div>

        <!-- TABEL PESERTA (NAMA, NPM, KONSENTRASI) -->
        <table class="peserta-table">
            <thead>
                <tr>
                    <th style="width: 45%;">Nama</th>
                    <th style="width: 25%;">NPM</th>
                    <th style="width: 30%;">Konsentrasi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pesertaList as $p)
                    @php
                        $pName = is_array($p) ? $p['name'] : $p->name;
                        $pNim = is_array($p) ? ($p['nim'] ?? '-') : ($p->nim ?? '-');
                        $pProdi = is_array($p) ? ($p['program_studi'] ?? 'Teknik Informatika') : ($p->program_studi ?? 'Teknik Informatika');
                        // Ringkas nama konsentrasi jika panjang
                        if (str_contains(strtolower($pProdi), 'informatika') || str_contains(strtolower($pProdi), 'komputer')) {
                            $pProdi = 'Ilmu Komputer';
                        }
                    @endphp
                    <tr>
                        <td class="center">{{ $pName }}</td>
                        <td class="center">{{ $pNim }}</td>
                        <td class="center">{{ $pProdi }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- PARAGRAF JADWAL & PENEMPATAN -->
        <div class="content-body" style="text-align: center; margin-bottom: 6px;">
            Untuk melaksanakan Praktek Industri di Instansi kami dengan jadwal yang tersedia pada
        </div>
        <div class="content-body" style="margin-bottom: 14px;">
            Tanggal <strong>{{ $tglMulaiFormatted }} s.d {{ $tglSelesaiFormatted }}</strong> di <strong>{{ ucwords(strtolower($namaBidang)) }}</strong>
        </div>

        <!-- PARAGRAF PENUTUP -->
        <div class="content-body" style="margin-bottom: 25px;">
            Demikian kami sampaikan atas perhatian Bapak/Ibu diucapkan terimakasih.
        </div>

        <!-- AREA TANDA TANGAN MANUAL -->
        <div style="height: 100px;"></div>
    </div>
</body>

</html>
