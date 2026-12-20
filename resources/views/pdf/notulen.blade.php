<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notulen Rapat - {{ $meeting->title }}</title>
    <style>
        @page {
            margin: 155px 50px 50px 50px;
            size: A4 portrait;
        }

        body {
            font-family: 'Trebuchet MS', Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.5;
            color: #000000;
            margin: 0;
            padding: 0;
        }

        header {
            position: fixed;
            top: -125px;
            left: 0px;
            right: 0px;
            height: 115px;
        }

        /* Watermark jika sifat dokumen Rahasia */
        .watermark {
            position: fixed;
            top: 35%;
            left: 5%;
            width: 90%;
            text-align: center;
            opacity: 0.08;
            font-size: 55pt;
            font-weight: bold;
            color: #b91c1c;
            transform: rotate(-35deg);
            z-index: -1000;
            text-transform: uppercase;
            letter-spacing: 5px;
        }
    </style>
</head>
<body>

    @if(in_array(strtolower($meeting->confidentiality ?? ''), ['rahasia', 'sangat rahasia']))
        <div class="watermark">RAHASIA</div>
    @endif

    <!-- 1. KOP SURAT (MUNCUL DI SETIAP HALAMAN MELALUI TAG HEADER) -->
    <header>
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td width="16%" align="left" valign="middle" style="width: 16%; text-align: left; vertical-align: middle;">
                    @if(!empty($skkLogoBase64))
                        <img src="data:image/png;base64,{{ $skkLogoBase64 }}" height="75" style="height: 75px; width: auto;" alt="SKK Migas">
                    @endif
                </td>
                <td width="68%" align="center" valign="middle" style="width: 68%; text-align: center; vertical-align: middle;">
                    <span style="font-size: 14pt; font-weight: bold; white-space: nowrap; color: #000000; letter-spacing: 0.2px;">KOMISARIS PT BUMI SIAK PUSAKO</span>
                    <div style="font-size: 9.5pt; font-weight: normal; line-height: 1.35; margin-top: 3px; color: #000000;">
                        Gedung Surya Dumai Lt. 6 Jalan Jendral Sudirman No. 395<br>
                        Pekanbaru 28116 – INDONESIA<br>
                        Telp : (62 0761) 855764 – Fax : (62 0761) 855765<br>
                        Website : https://www.bsp.co.id
                    </div>
                </td>
                <td width="16%" align="right" valign="middle" style="width: 16%; text-align: right; vertical-align: middle;">
                    @if(!empty($bspLogoBase64))
                        <img src="data:image/png;base64,{{ $bspLogoBase64 }}" height="85" style="height: 85px; width: auto;" alt="PT BSP">
                    @endif
                </td>
            </tr>
        </table>
        <hr style="border: none; border-top: 2px solid #000000; margin-top: 8px; margin-bottom: 0;">
    </header>

    <!-- 2. KONTEN UTAMA NOTULEN -->
    <main>
        <!-- JUDUL NOTULEN -->
        <div style="text-align: center; margin-bottom: 18px;">
            <span style="font-size: 12pt; font-weight: bold; text-transform: uppercase;">NOTULEN RAPAT</span><br>
            <span style="font-size: 12pt; font-weight: bold; text-decoration: underline;">Komisaris dan Direksi</span>
        </div>

        <!-- 3. TABEL METADATA (3 KOLOM, TITIK DUA SEJAJAR SEMPURNA) -->
        <table width="100%" border="0" cellpadding="2" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none; font-size: 11pt; line-height: 1.45; table-layout: fixed;">
            @if(!empty($meeting->letter_number))
            <tr>
                <td width="20%" align="left" valign="top" style="width: 20%; vertical-align: top;">Nomor Surat</td>
                <td width="3%" align="center" valign="top" style="width: 3%; text-align: center; vertical-align: top;">:</td>
                <td width="77%" align="left" valign="top" style="width: 77%; vertical-align: top;">{{ $meeting->letter_number }}</td>
            </tr>
            @endif
            <tr>
                <td width="20%" align="left" valign="top" style="width: 20%; vertical-align: top;">Hari/Tanggal</td>
                <td width="3%" align="center" valign="top" style="width: 3%; text-align: center; vertical-align: top;">:</td>
                <td width="77%" align="left" valign="top" style="width: 77%; vertical-align: top;">
                    {{ \Carbon\Carbon::parse($meeting->meeting_date_start)->locale('id')->isoFormat('dddd, D MMMM Y') }}
                    @if($meeting->meeting_date_end && !\Carbon\Carbon::parse($meeting->meeting_date_start)->isSameDay(\Carbon\Carbon::parse($meeting->meeting_date_end)))
                        &nbsp;s.d.&nbsp;{{ \Carbon\Carbon::parse($meeting->meeting_date_end)->locale('id')->isoFormat('dddd, D MMMM Y') }}
                    @endif
                </td>
            </tr>
            <tr>
                <td width="20%" align="left" valign="top" style="width: 20%; vertical-align: top;">Pukul</td>
                <td width="3%" align="center" valign="top" style="width: 3%; text-align: center; vertical-align: top;">:</td>
                <td width="77%" align="left" valign="top" style="width: 77%; vertical-align: top;">
                    @if($meeting->start_time)
                        {{ substr($meeting->start_time, 0, 5) }} WIB s.d. {{ $meeting->end_time ? substr($meeting->end_time, 0, 5) . ' WIB' : 'Selesai' }}
                    @else
                        Sesuai Arsip Pelaksanaan
                    @endif
                </td>
            </tr>
            <tr>
                <td width="20%" align="left" valign="top" style="width: 20%; vertical-align: top;">Tempat</td>
                <td width="3%" align="center" valign="top" style="width: 3%; text-align: center; vertical-align: top;">:</td>
                <td width="77%" align="left" valign="top" style="width: 77%; vertical-align: top;">
                    {{ $meeting->location ?: ($meeting->is_past_archive ? 'Arsip Rapat Lampau' : '-') }}
                    @if($meeting->meeting_mode === 'Online' && $meeting->location)
                        ({{ $meeting->platform ?? 'Online' }})
                    @endif
                </td>
            </tr>
            <tr>
                <td width="20%" align="left" valign="top" style="width: 20%; vertical-align: top;">Agenda</td>
                <td width="3%" align="center" valign="top" style="width: 3%; text-align: center; vertical-align: top;">:</td>
                <td width="77%" align="left" valign="top" style="width: 77%; vertical-align: top;">{{ $meeting->title }}</td>
            </tr>
            <tr>
                <td width="20%" align="left" valign="top" style="width: 20%; vertical-align: top;">Sub Agenda</td>
                <td width="3%" align="center" valign="top" style="width: 3%; text-align: center; vertical-align: top;">:</td>
                <td width="77%" align="left" valign="top" style="width: 77%; vertical-align: top;">{{ $meeting->sub_agenda ?: '-' }}</td>
            </tr>
        </table>

        <hr style="border: none; border-top: 1px solid #000000; margin-top: 8px; margin-bottom: 18px;">

        <!-- 4. ISI NOTULEN (6 POIN UTAMA + POIN TAMBAHAN DINAMIS ROMAWI) -->

        <!-- POIN I -->
        <div style="margin-bottom: 12px;">
            <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 3px;">
                <tr>
                    <td width="30" align="left" valign="top" style="width: 30px; font-weight: bold; vertical-align: top; line-height: 1.5;">I.</td>
                    <td align="left" valign="top" style="font-weight: bold; vertical-align: top; line-height: 1.5;">{{ $meeting->getResolvedPointTitle('attendees') }}:</td>
                </tr>
            </table>
            <div style="padding-left: 30px; text-align: justify; line-height: 1.5;">
                {!! nl2br(e($meeting->minutes_attendees ?: 'Rapat dihadiri oleh Komisaris, Direktur dan Pejabat atau Fungsi terkait sebagaimana daftar dan undangan terlampir.')) !!}
            </div>
        </div>

        <!-- POIN II -->
        <div style="margin-bottom: 12px;">
            <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 3px;">
                <tr>
                    <td width="30" align="left" valign="top" style="width: 30px; font-weight: bold; vertical-align: top; line-height: 1.5;">II.</td>
                    <td align="left" valign="top" style="font-weight: bold; vertical-align: top; line-height: 1.5;">{{ $meeting->getResolvedPointTitle('basis') }}:</td>
                </tr>
            </table>
            <div style="padding-left: 30px; text-align: justify; line-height: 1.5;">
                {!! nl2br(e($meeting->minutes_basis ?: '-')) !!}
            </div>
        </div>

        <!-- POIN III -->
        <div style="margin-bottom: 12px;">
            <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 3px;">
                <tr>
                    <td width="30" align="left" valign="top" style="width: 30px; font-weight: bold; vertical-align: top; line-height: 1.5;">III.</td>
                    <td align="left" valign="top" style="font-weight: bold; vertical-align: top; line-height: 1.5;">{{ $meeting->getResolvedPointTitle('opening') }}</td>
                </tr>
            </table>
            <div style="padding-left: 30px; text-align: justify; line-height: 1.5;">
                {!! nl2br(e($meeting->minutes_opening ?: '-')) !!}
            </div>
        </div>

        <!-- POIN IV -->
        <div style="margin-bottom: 12px;">
            <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 3px;">
                <tr>
                    <td width="30" align="left" valign="top" style="width: 30px; font-weight: bold; vertical-align: top; line-height: 1.5;">IV.</td>
                    <td align="left" valign="top" style="font-weight: bold; vertical-align: top; line-height: 1.5;">{{ $meeting->getResolvedPointTitle('directions') }}</td>
                </tr>
            </table>
            <div style="padding-left: 30px; text-align: justify; line-height: 1.5;">
                {!! nl2br(e($meeting->minutes_directions ?: ($meeting->discussion_points ?: '-'))) !!}
            </div>
        </div>

        <!-- POIN V -->
        <div style="margin-bottom: 12px;">
            <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 3px;">
                <tr>
                    <td width="30" align="left" valign="top" style="width: 30px; font-weight: bold; vertical-align: top; line-height: 1.5;">V.</td>
                    <td align="left" valign="top" style="font-weight: bold; vertical-align: top; line-height: 1.5;">{{ $meeting->getResolvedPointTitle('responses') }}</td>
                </tr>
            </table>
            <div style="padding-left: 30px; text-align: justify; line-height: 1.5;">
                {!! nl2br(e($meeting->minutes_responses ?: '-')) !!}
            </div>
        </div>

        <!-- POIN VI -->
        <div style="margin-bottom: 12px;">
            <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 3px;">
                <tr>
                    <td width="30" align="left" valign="top" style="width: 30px; font-weight: bold; vertical-align: top; line-height: 1.5;">VI.</td>
                    <td align="left" valign="top" style="font-weight: bold; vertical-align: top; line-height: 1.5;">{{ $meeting->getResolvedPointTitle('decisions') }}</td>
                </tr>
            </table>
            <div style="padding-left: 30px; text-align: justify; line-height: 1.5;">
                {!! nl2br(e($meeting->minutes_decisions ?: ($meeting->decisions ?: '-'))) !!}
            </div>
        </div>

        <!-- POIN TAMBAHAN DINAMIS (VII, VIII, dst.) -->
        @php $extraCounter = 7; @endphp
        @foreach(($meeting->additional_minutes_points ?? []) as $extraPoint)
            @if(!empty($extraPoint['title']) || !empty($extraPoint['content']))
            <div style="margin-bottom: 12px;">
                <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 3px;">
                    <tr>
                        <td width="30" align="left" valign="top" style="width: 30px; font-weight: bold; vertical-align: top; line-height: 1.5;">{{ \App\Models\Meeting::toRoman($extraCounter++) }}.</td>
                        <td align="left" valign="top" style="font-weight: bold; vertical-align: top; line-height: 1.5;">{{ $extraPoint['title'] ?? 'Pembahasan Tambahan' }}</td>
                    </tr>
                </table>
                <div style="padding-left: 30px; text-align: justify; line-height: 1.5;">
                    {!! nl2br(e($extraPoint['content'] ?? '-')) !!}
                </div>
            </div>
            @endif
        @endforeach

        <!-- 5. PENUTUP -->
        <div style="margin-top: 15px; text-align: justify; line-height: 1.5;">
            <p style="margin-top: 0; margin-bottom: 8px; text-align: justify;">
                Demikian risalah rapat ini dibuat untuk dipergunakan sebagai lampiran pada Notulen Rapat Agenda Rapat Koordinasi Direktur dan Komisaris Bulan {{ \Carbon\Carbon::parse($meeting->meeting_date_start)->locale('id')->isoFormat('MMMM Y') }}.
            </p>
            <div style="padding-left: 30px; margin-top: 0; margin-bottom: 8px; text-align: justify;">
                Rapat ditutup dengan penegasan bahwa seluruh rencana strategis harus ditindaklanjuti secara terukur, taat tata kelola, dan dapat dipertanggungjawabkan. Risalah ini menjadi dasar pemantauan oleh Komisaris dan pelaksanaan oleh Direktur sesuai kewenangan masing masing.
            </div>
            <p style="margin-top: 0; margin-bottom: 20px; text-align: justify;">
                Demikian risalah rapat ini dibuat untuk dipergunakan sebagaimana mestinya.
            </p>
        </div>

        <!-- 6. BLOK TANDA TANGAN (TERMASUK PT BUMI SIAK PUSAKO SESUAI CONTOH LAMPIRAN) -->
        <div style="page-break-inside: avoid; margin-top: 20px;">
            <div style="text-align: center; font-size: 11pt; margin-bottom: 5px;">
                PT Bumi Siak Pusako
            </div>

            @php
                $displayKomisaris = \App\Models\User::resolveFormalSignerName($komisarisName ?? null);
                $displayDirector = !empty($directorName) && strcasecmp(trim($directorName), 'Direktur') !== 0
                    ? $directorName
                    : '..........................................';
            @endphp
            <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none;">
                <tr>
                    <td width="50%" align="center" valign="top" style="width: 50%; text-align: center; vertical-align: top; padding-top: 55px;">
                        <span style="font-weight: bold; text-decoration: underline;">{{ $displayKomisaris }}</span><br>
                        <span>Komisaris</span>
                    </td>
                    <td width="50%" align="center" valign="top" style="width: 50%; text-align: center; vertical-align: top; padding-top: 55px;">
                        <span style="font-weight: bold; text-decoration: underline;">{{ $displayDirector }}</span><br>
                        <span>Direktur</span>
                    </td>
                </tr>
            </table>
        </div>
    </main>

    <script type="text/php">
        if (isset($pdf)) {
            $text = "Halaman {PAGE_NUM} dari {PAGE_COUNT}";
            $font = $fontMetrics->get_font("sans-serif", "normal");
            $size = 9;
            $color = array(0.4, 0.4, 0.4);
            $pdf->page_text(500, 810, $text, $font, $size, $color);
        }
    </script>
</body>
</html>
