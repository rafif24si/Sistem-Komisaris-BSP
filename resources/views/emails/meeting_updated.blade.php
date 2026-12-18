@php
    $changes = is_array($changedFields ?? null) ? $changedFields : [];
    $isChanged = static fn (string $key): bool => in_array($key, $changes, true);
    $isCancelled = $meeting->status === 'Dibatalkan' && $isChanged('status');

    $changeLabelsMap = [
        'title' => 'Judul / Agenda Rapat',
        'meeting_type' => 'Jenis Agenda',
        'confidentiality' => 'Sifat Kerahasiaan',
        'status' => 'Status Rapat',
        'date' => 'Hari & Tanggal',
        'time' => 'Waktu Pelaksanaan',
        'mode' => 'Mode Pelaksanaan',
        'location' => $meeting->meeting_mode === 'Online' ? 'Tautan / Link Rapat' : 'Lokasi / Ruangan',
        'discussion' => 'Pokok Bahasan',
        'attachment' => 'Lampiran Undangan / Materi',
    ];

    $changedLabels = [];
    foreach ($changes as $key) {
        if (isset($changeLabelsMap[$key])) {
            $changedLabels[] = $changeLabelsMap[$key];
        }
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isCancelled ? 'Pemberitahuan Pembatalan Rapat' : 'Ralat Undangan Rapat' }} - Komisaris PT Bumi Siak Pusako</title>
    <style>
        body {
            font-family: 'Segoe UI', Helvetica, Arial, sans-serif;
            background-color: #f1f5f9;
            margin: 0;
            padding: 24px 12px;
            color: #1e293b;
        }
        .container {
            max-width: 640px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
            border: 1px solid #e2e8f0;
        }
        .header {
            background-color: #194f2b;
            padding: 24px 32px;
            text-align: center;
            border-bottom: 4px solid {{ $isCancelled ? '#dc2626' : '#f59e0b' }};
        }
        .header img {
            max-height: 54px;
            width: auto;
            background: #ffffff;
            padding: 6px 14px;
            border-radius: 8px;
            display: inline-block;
            margin-bottom: 12px;
        }
        .header h1 {
            color: #ffffff;
            font-size: 18px;
            margin: 0;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .header p {
            color: #fef3c7;
            font-size: 12px;
            margin: 4px 0 0 0;
        }
        .content {
            padding: 32px;
        }
        .badge-revision {
            display: inline-block;
            background-color: {{ $isCancelled ? '#fef2f2' : '#fffbeb' }};
            color: {{ $isCancelled ? '#991b1b' : '#b45309' }};
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 5px 14px;
            border-radius: 9999px;
            border: 1px solid {{ $isCancelled ? '#fca5a5' : '#fcd34d' }};
            margin-bottom: 16px;
        }
        .notice-box {
            background-color: {{ $isCancelled ? '#fef2f2' : '#fffbeb' }};
            border: 1px solid {{ $isCancelled ? '#fecaca' : '#fde68a' }};
            border-left: 4px solid {{ $isCancelled ? '#dc2626' : '#f59e0b' }};
            border-radius: 6px;
            padding: 14px 16px;
            margin-bottom: 20px;
            font-size: 13px;
            color: {{ $isCancelled ? '#991b1b' : '#92400e' }};
            line-height: 1.5;
        }
        .agenda-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #194f2b;
            border-radius: 6px;
            padding: 16px;
            margin-bottom: 24px;
        }
        .agenda-title {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            margin: 0 0 6px 0;
        }
        .agenda-type {
            font-size: 12px;
            color: #64748b;
            font-weight: 500;
            line-height: 1.6;
        }
        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
            font-size: 13px;
        }
        .details-table th, .details-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
            text-align: left;
            vertical-align: top;
        }
        .details-table th {
            width: 32%;
            color: #64748b;
            font-weight: 600;
            background-color: #f8fafc;
        }
        .details-table td {
            color: #1e293b;
            font-weight: 500;
        }
        .row-changed th {
            background-color: #fffbeb;
            color: #92400e;
        }
        .row-changed td {
            background-color: #fffdf5;
        }
        .highlight-badge {
            display: inline-block;
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 4px;
            margin-left: 6px;
            vertical-align: middle;
        }
        .cancelled-badge {
            display: inline-block;
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 4px;
            margin-left: 6px;
            vertical-align: middle;
        }
        .btn-link {
            display: inline-block;
            background-color: #194f2b;
            color: #ffffff !important;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            margin-top: 8px;
        }
        .footer {
            background-color: #f8fafc;
            padding: 24px 32px;
            text-align: center;
            border-top: 1px solid #e2e8f0;
            font-size: 11px;
            color: #64748b;
            line-height: 1.6;
        }
        .footer strong {
            color: #334155;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            @if(file_exists(public_path('images/logo.png')))
                <img src="{{ $message->embed(public_path('images/logo.png')) }}" alt="Logo PT Bumi Siak Pusako" />
            @endif
            <h1>PT BUMI SIAK PUSAKO</h1>
            <p>Komisaris &bull; SIAK (Sistem Informasi Administrasi Komisaris)</p>
        </div>

        <!-- Main Content -->
        <div class="content">
            <span class="badge-revision">
                @if($isCancelled)
                    &#10005; Pemberitahuan Pembatalan Rapat
                @else
                    &#9888; Pemberitahuan Ralat Rapat
                @endif
            </span>

            <!-- Dynamic Notice Box -->
            <div class="notice-box">
                @if($isCancelled)
                    <strong>Agenda Rapat Dibatalkan:</strong> Dengan ini diberitahukan bahwa agenda rapat di bawah ini telah <strong>Dibatalkan</strong>. Mohon abaikan undangan sebelumnya hingga jadwal pengganti diinformasikan kembali.
                @elseif(count($changedLabels) > 0)
                    <strong>Pemberitahuan Ralat:</strong> Terdapat perubahan pada informasi berikut: <strong>{{ implode(', ', $changedLabels) }}</strong>. Mohon perhatikan rincian terbaru yang ditandai label <em>Diperbarui</em> di bawah ini.
                @else
                    <strong>Pemberitahuan Ralat:</strong> Berikut disampaikan kembali rincian informasi terbaru untuk agenda rapat ini. Mohon perhatikan detail pelaksanaan di bawah ini.
                @endif
            </div>

            <p style="font-size: 14px; margin-top: 0;">
                Kepada Yth. <strong>{{ isset($attendance) && $attendance ? ($attendance->name ?: $attendance->email) : 'Bapak/Ibu Peserta Rapat' }}</strong>,<br>
                Di Tempat
            </p>

            <p style="font-size: 13px; line-height: 1.6; color: #334155;">
                @if($isCancelled)
                    Dengan hormat, Sekretariat Komisaris PT Bumi Siak Pusako menyampaikan informasi pembatalan untuk agenda rapat berikut:
                @else
                    Dengan hormat, Sekretariat Komisaris PT Bumi Siak Pusako menyampaikan ralat informasi untuk agenda rapat berikut:
                @endif
            </p>

            <!-- Agenda Box -->
            <div class="agenda-box">
                <div class="agenda-title">
                    {{ $meeting->title }}
                    @if($isChanged('title'))
                        <span class="highlight-badge">Diperbarui</span>
                    @endif
                </div>
                <div class="agenda-type">
                    Jenis Agenda: <strong>{{ $meeting->meeting_type }}</strong>
                    @if($isChanged('meeting_type'))<span class="highlight-badge">Diperbarui</span>@endif
                    &bull; Sifat: <strong>{{ $meeting->confidentiality }}</strong>
                    @if($isChanged('confidentiality'))<span class="highlight-badge">Diperbarui</span>@endif
                    &bull; Status: <strong>{{ $meeting->status }}</strong>
                    @if($isChanged('status'))
                        <span class="{{ $isCancelled ? 'cancelled-badge' : 'highlight-badge' }}">Diperbarui</span>
                    @endif
                </div>
            </div>

            <!-- Table Schedule Details (Dynamic Highlight on Changed Fields Only) -->
            <table class="details-table">
                <tr class="{{ $isChanged('date') ? 'row-changed' : '' }}">
                    <th>Hari, Tanggal</th>
                    <td>
                        <strong>{{ \Carbon\Carbon::parse($meeting->meeting_date_start)->locale('id')->isoFormat('dddd, D MMMM Y') }}
                        @if($meeting->meeting_date_end && !\Carbon\Carbon::parse($meeting->meeting_date_start)->isSameDay(\Carbon\Carbon::parse($meeting->meeting_date_end)))
                            s.d. {{ \Carbon\Carbon::parse($meeting->meeting_date_end)->locale('id')->isoFormat('dddd, D MMMM Y') }}
                        @endif</strong>
                        @if($isChanged('date'))
                            <span class="highlight-badge">Diperbarui</span>
                        @endif
                    </td>
                </tr>
                <tr class="{{ $isChanged('time') ? 'row-changed' : '' }}">
                    <th>Waktu Pelaksanaan</th>
                    <td>
                        <strong>@if($meeting->start_time)
                            {{ substr((string) $meeting->start_time, 0, 5) }} WIB
                            @if($meeting->end_time)
                                s.d. {{ substr((string) $meeting->end_time, 0, 5) }} WIB
                            @else
                                s.d. Selesai
                            @endif
                        @else
                            Sesuai Jadwal Undangan
                        @endif</strong>
                        @if($isChanged('time'))
                            <span class="highlight-badge">Diperbarui</span>
                        @endif
                    </td>
                </tr>
                <tr class="{{ $isChanged('mode') ? 'row-changed' : '' }}">
                    <th>Mode Pelaksanaan</th>
                    <td>
                        <strong>{{ $meeting->meeting_mode }}</strong>
                        @if($meeting->meeting_mode === 'Online')
                            ({{ $meeting->platform }})
                        @else
                            (Tatap Muka)
                        @endif
                        @if($isChanged('mode'))
                            <span class="highlight-badge">Diperbarui</span>
                        @endif
                    </td>
                </tr>
                <tr class="{{ $isChanged('location') ? 'row-changed' : '' }}">
                    <th>
                        {{ $meeting->meeting_mode === 'Online' ? 'Tautan / Link Rapat' : 'Lokasi / Ruangan' }}
                    </th>
                    <td>
                        @if($meeting->meeting_mode === 'Online' && is_string($meeting->location) && (str_starts_with($meeting->location, 'http://') || str_starts_with($meeting->location, 'https://')))
                            <div style="margin-bottom: 6px;">
                                <a href="{{ $meeting->location }}" target="_blank" class="btn-link">
                                    Gabung ke {{ $meeting->platform }} &rarr;
                                </a>
                                @if($isChanged('location'))
                                    <span class="highlight-badge">Diperbarui</span>
                                @endif
                            </div>
                            <span style="font-size: 11px; color: #64748b; word-break: break-all;">
                                Tautan langsung: <a href="{{ $meeting->location }}" target="_blank" style="color: #194f2b;">{{ $meeting->location }}</a>
                            </span>
                        @else
                            <strong>{{ $meeting->location }}</strong>
                            @if($isChanged('location'))
                                <span class="highlight-badge">Diperbarui</span>
                            @endif
                        @endif
                    </td>
                </tr>
                @if($meeting->sub_agenda || $meeting->discussion_points)
                <tr class="{{ $isChanged('discussion') ? 'row-changed' : '' }}">
                    <th>Pokok Bahasan</th>
                    <td>
                        {{ $meeting->sub_agenda ?: $meeting->discussion_points }}
                        @if($isChanged('discussion'))
                            <span class="highlight-badge">Diperbarui</span>
                        @endif
                    </td>
                </tr>
                @endif
            </table>

            @if($meeting->attachment_path)
                <div style="background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 12px 16px; margin-bottom: 20px; font-size: 12px; color: #166534;">
                    <strong>&#128206; Lampiran Undangan Fisik:</strong> Surat undangan / materi pendukung telah dilampirkan langsung pada email ini.
                    @if($isChanged('attachment'))
                        <span class="highlight-badge">Diperbarui</span>
                    @endif
                </div>
            @endif

            @if(!$isCancelled && isset($attendance) && $attendance && $attendance->token)
                <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px 20px; margin-bottom: 24px; text-align: center;">
                    <div style="font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 6px;">Konfirmasi Kehadiran (RSVP)</div>
                    <div style="font-size: 12px; color: #64748b; margin-bottom: 14px;">
                        Mohon konfirmasi kembali kehadiran Bapak/Ibu sesuai rincian rapat terbaru di atas:
                    </div>
                    <div>
                        <a href="{{ route('meetings.rsvp', ['token' => $attendance->token, 'status' => 'attending']) }}"
                           style="display: inline-block; background-color: #16a34a; color: #ffffff !important; text-decoration: none; padding: 10px 24px; border-radius: 6px; font-size: 13px; font-weight: 700; margin: 4px 6px;">
                            &#10003; Saya Hadir
                        </a>
                        <a href="{{ route('meetings.rsvp', ['token' => $attendance->token, 'status' => 'declined']) }}"
                           style="display: inline-block; background-color: #dc2626; color: #ffffff !important; text-decoration: none; padding: 10px 24px; border-radius: 6px; font-size: 13px; font-weight: 700; margin: 4px 6px;">
                            &#10005; Tidak Hadir
                        </a>
                    </div>
                </div>
            @endif

            <p style="font-size: 13px; line-height: 1.6; color: #334155;">
                @if($isCancelled)
                    Kami memohon maaf atas ketidaknyamanan yang timbul akibat pembatalan agenda rapat ini. Terima kasih atas perhatian dan pengertian Bapak/Ibu.
                @else
                    Kami memohon maaf atas ketidaknyamanan yang mungkin timbul akibat penyesuaian ini. Kami sangat mengharapkan kehadiran Bapak/Ibu tepat waktu sesuai rincian terbaru yang telah ditetapkan.
                @endif
            </p>

            <div style="margin-top: 28px; font-size: 13px; color: #334155;">
                Hormat kami,<br>
                <strong>Sekretariat Komisaris</strong><br>
                <span>PT Bumi Siak Pusako</span>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <strong>PT BUMI SIAK PUSAKO</strong> &bull; Badan Usaha Milik Daerah (BUMD)<br>
            Pengelola Wilayah Kerja Coastal Plain Pekanbaru (WK CPP)<br>
            Gedung Surya Dumai Lt. 4, 6 & 8, Jl. Jend. Sudirman No. 395, Pekanbaru, Riau 28116<br>
            Telp: (62-761) 855-764 &bull; Email: helpdesk@bsp.co.id &bull; Website: https://www.bsp.co.id<br>
            <span style="font-size: 10px; color: #94a3b8; display: block; margin-top: 8px;">
                Email ini dibuat dan dikirim secara otomatis oleh SIAK (Sistem Informasi Administrasi Komisaris) PT Bumi Siak Pusako. Mohon tidak membalas langsung ke alamat ini.
            </span>
        </div>
    </div>
</body>
</html>
