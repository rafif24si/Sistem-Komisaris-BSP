<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Book Panduan Penggunaan Sistem - Komisaris PT BSP</title>
    <style>
        @page {
            margin: 145px 42px 50px 42px;
            size: A4 portrait;
        }

        body {
            font-family: 'Trebuchet MS', Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.45;
            color: #111827;
            margin: 0;
            padding: 0;
        }

        header {
            position: fixed;
            top: -120px;
            left: 0px;
            right: 0px;
            height: 110px;
        }

        footer {
            position: fixed;
            bottom: -32px;
            left: 0px;
            right: 0px;
            height: 24px;
            font-size: 8pt;
            color: #374151;
            border-top: 1px solid #000000;
            padding-top: 4px;
        }

        .title-block {
            text-align: center;
            margin-top: 4px;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 1.5px solid #194f2b;
        }

        .doc-title {
            font-size: 13pt;
            font-weight: bold;
            color: #000000;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }

        .doc-subtitle {
            font-size: 10pt;
            font-weight: bold;
            color: #194f2b;
            margin-bottom: 4px;
        }

        .doc-meta {
            font-size: 8.5pt;
            color: #4b5563;
        }

        .toc-heading {
            font-size: 10pt;
            font-weight: bold;
            color: #194f2b;
            text-transform: uppercase;
            margin-top: 6px;
            margin-bottom: 6px;
        }

        .formal-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #d1d5db;
            font-size: 8.5pt;
            margin-bottom: 14px;
        }

        .formal-table th {
            background-color: #f3f4f6;
            color: #111827;
            font-weight: bold;
            padding: 6px 8px;
            border: 1px solid #d1d5db;
            font-size: 8pt;
            text-transform: uppercase;
            text-align: left;
        }

        .formal-table td {
            padding: 5px 8px;
            border: 1px solid #d1d5db;
            vertical-align: top;
            color: #1f2937;
        }

        .formal-table tr {
            page-break-inside: avoid;
        }

        .chapter-wrapper {
            margin-top: 16px;
            margin-bottom: 14px;
        }

        .chapter-header {
            background-color: #f3f4f6;
            border-left: 4px solid #194f2b;
            border-top: 1px solid #d1d5db;
            border-right: 1px solid #d1d5db;
            border-bottom: 1px solid #d1d5db;
            padding: 8px 10px;
            margin-bottom: 8px;
            page-break-inside: avoid;
        }

        .chapter-title {
            font-size: 10.5pt;
            font-weight: bold;
            color: #111827;
            margin: 0 0 2px 0;
        }

        .chapter-sub {
            font-size: 8.5pt;
            color: #4b5563;
            margin: 0 0 3px 0;
        }

        .chapter-roles {
            font-size: 8pt;
            color: #194f2b;
            font-weight: bold;
        }

        .block-title {
            font-size: 9pt;
            font-weight: bold;
            color: #194f2b;
            text-transform: uppercase;
            margin-top: 8px;
            margin-bottom: 4px;
        }

        .purpose-box {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 7px 9px;
            font-size: 9pt;
            color: #1f2937;
            margin-bottom: 6px;
        }

        .compact-list {
            margin: 2px 0 8px 18px;
            padding: 0;
        }

        .compact-list li {
            margin-bottom: 3px;
            font-size: 9pt;
            color: #1f2937;
        }

        .faq-item {
            border: 1px solid #e5e7eb;
            background-color: #f9fafb;
            padding: 6px 8px;
            margin-bottom: 6px;
            page-break-inside: avoid;
        }

        .faq-q {
            font-size: 8.5pt;
            font-weight: bold;
            color: #111827;
            margin-bottom: 2px;
        }

        .faq-a {
            font-size: 8.5pt;
            color: #374151;
            margin: 0;
        }
    </style>
</head>
<body>

    <!-- 1. KOP SURAT RESMI (MUNCUL DI SETIAP HALAMAN) -->
    <header>
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td width="16%" align="left" valign="middle" style="width: 16%; text-align: left; vertical-align: middle;">
                    @if(!empty($skkLogoBase64))
                        <img src="data:image/png;base64,{{ $skkLogoBase64 }}" height="70" style="height: 70px; width: auto;" alt="SKK Migas">
                    @endif
                </td>
                <td width="68%" align="center" valign="middle" style="width: 68%; text-align: center; vertical-align: middle;">
                    <span style="font-size: 13pt; font-weight: bold; white-space: nowrap; color: #000000; letter-spacing: 0.2px;">KOMISARIS</span>
                    <div style="font-size: 10.5pt; font-weight: bold; color: #000000; margin-top: 1px;">PT BUMI SIAK PUSAKO</div>
                    <div style="font-size: 8.5pt; font-weight: normal; line-height: 1.35; margin-top: 2px; color: #000000;">
                        Gedung Surya Dumai Lt. 6 Jalan Jendral Sudirman No. 395, Pekanbaru 28116<br>
                        Telp : (62 0761) 855764 – Fax : (62 0761) 855765 | Website : https://www.bsp.co.id
                    </div>
                </td>
                <td width="16%" align="right" valign="middle" style="width: 16%; text-align: right; vertical-align: middle;">
                    @if(!empty($bspLogoBase64))
                        <img src="data:image/png;base64,{{ $bspLogoBase64 }}" height="78" style="height: 78px; width: auto;" alt="PT BSP">
                    @endif
                </td>
            </tr>
        </table>
        <hr style="border: none; border-top: 2px solid #000000; margin-top: 6px; margin-bottom: 0;">
    </header>

    <!-- FOOTER RESMI -->
    <footer>
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td width="62%" align="left">
                    SIAK (Sistem Informasi Administrasi Komisaris) PT BSP | E-Book Panduan Penggunaan Sistem
                </td>
                <td width="38%" align="right">
                    Diunduh pada: {{ $downloadedAt }}
                </td>
            </tr>
        </table>
    </footer>

    <!-- JUDUL DOKUMEN -->
    <div class="title-block">
        <div class="doc-title">E-Book Panduan Penggunaan Sistem</div>
        <div class="doc-subtitle">SIAK (Sistem Informasi Administrasi Komisaris) PT Bumi Siak Pusako</div>
        <div class="doc-meta">
            Total Bab Tersedia: {{ $totalChapters }} Bab &nbsp;|&nbsp; Diunduh oleh: {{ \App\Models\User::resolveFormalSignerName($downloadedBy ?? null) }}
        </div>
    </div>

    <!-- DAFTAR ISI RINGKAS -->
    <div class="toc-heading">Daftar Isi Panduan</div>
    <table class="formal-table" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th width="10%" style="text-align: center;">Bab</th>
                <th width="38%">Modul / Topik</th>
                <th width="52%">Ringkasan Cakupan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($chapters as $idx => $chapter)
                <tr>
                    <td style="text-align: center; font-weight: bold;">{{ $idx + 1 }}</td>
                    <td style="font-weight: bold;">{{ $chapter['title'] }}</td>
                    <td>{{ $chapter['subtitle'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- KONTEN PER BAB -->
    @foreach($chapters as $idx => $chapter)
        <div class="chapter-wrapper">
            <div class="chapter-header">
                <div class="chapter-title">Bab {{ $idx + 1 }} &mdash; {{ $chapter['title'] }}</div>
                <div class="chapter-sub">{{ $chapter['subtitle'] }}</div>
                @if(!empty($chapter['roles']))
                    <div class="chapter-roles">
                        Peran Terkait: {{ implode(', ', $chapter['roles']) }}
                    </div>
                @endif
            </div>

            <div class="block-title">1. Fungsi &amp; Tujuan Modul</div>
            <div class="purpose-box">{{ $chapter['purpose'] }}</div>

            @if(!empty($chapter['workflow']))
                <div class="block-title">2. Alur Kerja Singkat</div>
                <ol class="compact-list">
                    @foreach($chapter['workflow'] as $step)
                        <li>{{ $step }}</li>
                    @endforeach
                </ol>
            @endif

            @if(!empty($chapter['glossary']))
                <div class="block-title">3. Kamus Istilah &amp; Arti Kolom Form</div>
                <table class="formal-table" cellpadding="0" cellspacing="0">
                    <thead>
                        <tr>
                            <th width="30%">Istilah / Kolom Form</th>
                            <th width="70%">Penjelasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($chapter['glossary'] as $entry)
                            <tr>
                                <td style="font-weight: bold;">{{ $entry['term'] }}</td>
                                <td>{{ $entry['definition'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if(!empty($chapter['outputs']))
                <div class="block-title">4. Output yang Dihasilkan</div>
                <ul class="compact-list">
                    @foreach($chapter['outputs'] as $outputItem)
                        <li>{{ $outputItem }}</li>
                    @endforeach
                </ul>
            @endif

            @if(!empty($chapter['faqs']))
                <div class="block-title">Tanya Jawab Praktis Sehari-Hari (FAQ)</div>
                @foreach($chapter['faqs'] as $faq)
                    <div class="faq-item">
                        <div class="faq-q">T: {{ $faq['question'] }}</div>
                        <p class="faq-a">J: {{ $faq['answer'] }}</p>
                    </div>
                @endforeach
            @endif
        </div>
    @endforeach

</body>
</html>
