<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar Disposisi - {{ $disposition->letter?->letter_number ?? $disposition->id }}</title>
    <style>
        @page {
            margin: 145px 45px 50px 45px;
            size: A4 portrait;
        }
        body {
            font-family: 'Trebuchet MS', Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.45;
            color: #000000;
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
            color: #333333;
            border-top: 1px solid #000000;
            padding-top: 4px;
        }
        .watermark {
            position: fixed;
            top: 38%;
            left: 8%;
            width: 84%;
            text-align: center;
            opacity: 0.08;
            font-size: 56pt;
            font-weight: bold;
            color: #b91c1c;
            transform: rotate(-35deg);
            z-index: -1000;
            letter-spacing: 6px;
        }
        .sheet-title {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 4px 0 12px 0;
            padding: 6px 0;
            border-top: 2px solid #000000;
            border-bottom: 2px solid #000000;
            background-color: #f3f4f6;
        }
        .box-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #000000;
            margin-bottom: 12px;
        }
        .box-table th, .box-table td {
            border: 1px solid #000000;
            padding: 6px 8px;
            vertical-align: top;
            text-align: left;
            font-size: 9.5pt;
        }
        .box-table th {
            background-color: #f3f4f6;
            font-weight: bold;
        }
        .check-box {
            display: inline-block;
            width: 11px;
            height: 11px;
            border: 1px solid #000000;
            text-align: center;
            line-height: 11px;
            font-size: 9pt;
            font-weight: bold;
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <header>
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td width="16%" align="left" valign="middle">
                    @if(!empty($skkLogoBase64))
                        <img src="data:image/png;base64,{{ $skkLogoBase64 }}" height="72" style="height: 72px; width: auto;" alt="SKK Migas">
                    @endif
                </td>
                <td width="68%" align="center" valign="middle" style="text-align: center;">
                    <span style="font-size: 13.5pt; font-weight: bold; color: #000000;">KOMISARIS PT BUMI SIAK PUSAKO</span>
                    <div style="font-size: 9pt; line-height: 1.35; margin-top: 3px; color: #000000;">
                        Gedung Surya Dumai Lt. 6 Jalan Jendral Sudirman No. 395<br>
                        Pekanbaru 28116 – INDONESIA<br>
                        Telp : (62 0761) 855764 – Fax : (62 0761) 855765 | Website : https://www.bsp.co.id
                    </div>
                </td>
                <td width="16%" align="right" valign="middle" style="text-align: right;">
                    @if(!empty($bspLogoBase64))
                        <img src="data:image/png;base64,{{ $bspLogoBase64 }}" height="82" style="height: 82px; width: auto;" alt="PT BSP">
                    @endif
                </td>
            </tr>
        </table>
        <hr style="border: none; border-top: 2px solid #000000; margin-top: 6px; margin-bottom: 0;">
    </header>

    <footer>
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td width="60%" align="left">SIAK (Sistem Informasi Administrasi Komisaris) PT Bumi Siak Pusako</td>
                <td width="40%" align="right">Dicetak: {{ $printedAt }}</td>
            </tr>
        </table>
    </footer>

    <main>
        <div class="sheet-title">LEMBAR DISPOSISI</div>

        @php
            $letter = $disposition->letter;
            $directionLabel = match ($letter?->direction) {
                'outgoing' => 'Surat Keluar',
                'cc' => 'Surat Tembusan',
                default => 'Surat Masuk',
            };
            $recipientsList = $disposition->recipients->count() > 0
                ? $disposition->recipients
                : collect($disposition->recipient ? [(object)['user' => $disposition->recipient, 'status' => $disposition->status, 'completion_notes' => $disposition->completion_notes]] : []);
        @endphp

        <!-- 1. INFORMASI SURAT -->
        <table class="box-table">
            <tr>
                <td width="50%">
                    <strong>Surat Dari:</strong><br>
                    {{ $letter?->sender ?? '-' }}@if(!empty($letter?->sender_pic)) (PIC: {{ $letter->sender_pic }})@endif
                </td>
                <td width="50%">
                    <strong>Diterima / Tanggal Surat:</strong><br>
                    {{ $letter?->letter_date ? \Carbon\Carbon::parse($letter->letter_date)->locale('id')->isoFormat('D MMMM Y') : '-' }}
                </td>
            </tr>
            <tr>
                <td>
                    <strong>Nomor Surat:</strong><br>
                    <span style="font-family: monospace; font-weight: bold;">{{ $letter?->letter_number ?? '-' }}</span>
                </td>
                <td>
                    <strong>Sifat Perintah:</strong><br>
                    <span style="margin-right: 18px;">
                        <span class="check-box">{{ $disposition->urgency === 'Biasa' ? 'V' : '' }}</span>Biasa
                    </span>
                    <span>
                        <span class="check-box">{{ $disposition->urgency === 'Segera' ? 'V' : '' }}</span>Segera
                    </span>
                </td>
            </tr>
            <tr>
                <td>
                    <strong>Lingkup &amp; Arah Dokumen:</strong><br>
                    {{ $letter?->scope === 'external' ? 'Eksternal' : 'Internal' }} — {{ $directionLabel }}
                </td>
                <td>
                    <strong>Tenggat Waktu Penyelesaian:</strong><br>
                    <strong>{{ $disposition->due_date ? \Carbon\Carbon::parse($disposition->due_date)->locale('id')->isoFormat('D MMMM Y') : '-' }}</strong>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <strong>Perihal:</strong><br>
                    <div style="margin-top: 3px; font-weight: bold;">{{ $letter?->subject ?? '-' }}</div>
                </td>
            </tr>
        </table>

        <!-- 2. DITERUSKAN KEPADA (MULTI-TUJUAN) & INSTRUKSI -->
        <table class="box-table">
            <thead>
                <tr>
                    <th width="50%">DITERUSKAN KEPADA YTH. (C.Q. UNIT TERKAIT)</th>
                    <th width="50%">DENGAN HORMAT HARAP / INSTRUKSI:</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="padding: 8px 10px;">
                        @if($recipientsList->count() > 0)
                            <table width="100%" border="0" cellpadding="2" cellspacing="0" style="border: none; border-collapse: collapse;">
                                @foreach($recipientsList as $idx => $rec)
                                    @php
                                        $u = $rec->user;
                                        $dept = $u?->employee?->department ?? $u?->department;
                                        $recStatus = match ($rec->status ?? 'pending') {
                                            'completed' => 'Selesai',
                                            'in_progress' => 'Dalam Proses',
                                            default => 'Menunggu',
                                        };
                                    @endphp
                                    <tr>
                                        <td style="border: none; padding: 3px 0; width: 20px;">{{ $idx + 1 }}.</td>
                                        <td style="border: none; padding: 3px 0;">
                                            <strong>{{ $u ? \App\Models\User::resolveFormalSignerName($u->name, $u->role) : '-' }}</strong>
                                            @if($dept)
                                                <br><span style="font-size: 8.5pt; color: #333333;">Unit: {{ $dept->code }} - {{ $dept->name }}</span>
                                            @endif
                                            <span style="font-size: 8pt; color: #555555;"> [Status: {{ $recStatus }}]</span>
                                            @if(!empty($rec->completion_notes))
                                                <br><span style="font-size: 8pt; color: #222222; font-style: italic;">Catatan: {{ $rec->completion_notes }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @else
                            -
                        @endif
                    </td>
                    <td style="padding: 8px 10px;">
                        @php
                            $instructionChoices = !empty($allInstructions) ? $allInstructions : [
                                'Untuk Ditindaklanjuti', 'Untuk Diketahui', 'Untuk Dibalas',
                                'Untuk Dikoordinasikan', 'Dipelajari', 'Diarsipkan',
                            ];
                            if ($disposition->instruction && !in_array($disposition->instruction, $instructionChoices)) {
                                $instructionChoices[] = $disposition->instruction;
                            }
                        @endphp
                        @foreach($instructionChoices as $instName)
                            <div style="margin-bottom: 5px;">
                                <span class="check-box">{{ strcasecmp(trim($disposition->instruction ?? ''), trim($instName)) === 0 ? 'V' : '' }}</span>
                                <span style="{{ strcasecmp(trim($disposition->instruction ?? ''), trim($instName)) === 0 ? 'font-weight: bold;' : '' }}">
                                    {{ $instName }}
                                </span>
                            </div>
                        @endforeach
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- 3. CATATAN PIMPINAN & LAPORAN TINDAK LANJUT -->
        <table class="box-table">
            <tr>
                <th width="100%">CATATAN TAMBAHAN / ARAHAN PIMPINAN KOMISARIS:</th>
            </tr>
            <tr>
                <td style="min-height: 75px; padding: 10px;">
                    {!! nl2br(e($disposition->notes ?: 'Mohon dilaksanakan sesuai ketentuan dan tata kelola perusahaan yang berlaku.')) !!}
                </td>
            </tr>
            @if($disposition->completion_notes)
                <tr>
                    <th>CATATAN LAPORAN TINDAK LANJUT:</th>
                </tr>
                <tr>
                    <td style="padding: 10px;">
                        {!! nl2br(e($disposition->completion_notes)) !!}
                        @if($disposition->completed_at)
                            <div style="font-size: 8.5pt; color: #333333; margin-top: 6px;">
                                Diselesaikan pada: {{ \Carbon\Carbon::parse($disposition->completed_at)->locale('id')->isoFormat('D MMMM Y, HH:mm') }} WIB
                            </div>
                        @endif
                    </td>
                </tr>
            @endif
        </table>

        <!-- 4. BLOK TANDA TANGAN RESMI -->
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border: none; margin-top: 18px; page-break-inside: avoid;">
            <tr>
                <td width="52%" style="border: none;"></td>
                <td width="48%" align="center" style="border: none; text-align: center;">
                    <div>Pekanbaru, {{ \Carbon\Carbon::parse($disposition->created_at)->locale('id')->isoFormat('D MMMM Y') }}</div>
                    <div style="font-weight: bold; margin-top: 3px;">PT Bumi Siak Pusako</div>
                    <div style="height: 55px;"></div>
                    @php
                        $resolvedSignerName = \App\Models\User::resolveFormalSignerName(
                            $signerName ?? $disposition->sender?->name,
                            $disposition->sender?->role
                        );
                    @endphp
                    <div style="font-weight: bold; text-decoration: underline;">{{ $resolvedSignerName }}</div>
                    <div style="font-size: 8.5pt; color: #333333;">{{ $senderTitle ?? 'Komisaris' }}</div>
                </td>
            </tr>
        </table>
    </main>
</body>
</html>
