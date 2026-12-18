<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Kehadiran Rapat — Komisaris PT Bumi Siak Pusako</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32x32.png') }}?v=2">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f1f5f9;
            margin: 0;
            padding: 32px 16px;
            color: #1e293b;
        }
        .card {
            max-width: 560px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
            border: 1px solid #e2e8f0;
        }
        .header {
            background: #194f2b;
            color: #ffffff;
            padding: 24px 28px;
            text-align: center;
            border-bottom: 4px solid #22c55e;
        }
        .header-logo {
            max-height: 54px;
            width: auto;
            background: #ffffff;
            padding: 6px 16px;
            border-radius: 10px;
            display: inline-block;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.14);
        }
        .header h1 {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            letter-spacing: 0.4px;
        }
        .header p {
            margin: 4px 0 0;
            font-size: 12px;
            color: #d1fae5;
        }
        .body {
            padding: 28px;
            text-align: center;
        }
        .status-badge {
            display: inline-block;
            padding: 8px 18px;
            border-radius: 9999px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 16px;
        }
        .badge-attending {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .badge-declined {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        .info-box {
            text-align: left;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            margin: 20px 0;
            font-size: 13px;
            line-height: 1.6;
        }
        .info-row {
            margin-bottom: 6px;
        }
        .info-label {
            color: #64748b;
            font-weight: 600;
            display: inline-block;
            width: 115px;
        }
        .reason-box {
            text-align: left;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            margin: 18px 0;
        }
        .reason-title {
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            margin: 0 0 4px;
        }
        .reason-hint {
            font-size: 12px;
            color: #64748b;
            margin: 0 0 10px;
        }
        .reason-textarea {
            width: 100%;
            box-sizing: border-box;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 12px;
            font-family: inherit;
            font-size: 13px;
            color: #0f172a;
            background: #ffffff;
            resize: vertical;
        }
        .reason-textarea:focus {
            outline: none;
            border-color: #194f2b;
            box-shadow: 0 0 0 2px rgba(25, 79, 43, 0.15);
        }
        .submit-btn {
            margin-top: 10px;
            background: #194f2b;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 9px 18px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .submit-btn:hover {
            background: #123b20;
        }
        .alert-success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 12px;
        }
        .alert-error {
            color: #b91c1c;
            font-size: 12px;
            margin-top: 6px;
        }
        .switch-btn {
            display: inline-block;
            margin-top: 8px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid #cbd5e1;
            color: #334155;
            background: #ffffff;
        }
        .switch-btn:hover {
            background: #f8fafc;
        }
        .footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 16px;
            text-align: center;
            font-size: 11px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            @if(file_exists(public_path('images/logo.png')))
                <img src="{{ asset('images/logo.png') }}" alt="Logo PT Bumi Siak Pusako" class="header-logo">
            @endif
            <h1>KOMISARIS PT BUMI SIAK PUSAKO</h1>
            <p>SIAK (Sistem Informasi Administrasi Komisaris) &bull; Konfirmasi Kehadiran (RSVP)</p>
        </div>
        <div class="body">
            @if($attendance->status === 'attending')
                <div class="status-badge badge-attending">&#10003; Konfirmasi: HADIR</div>
                <h2 style="margin: 0 0 8px; font-size: 18px; color: #0f172a;">Terima Kasih Atas Konfirmasi Anda</h2>
                <p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.6;">
                    Status kehadiran Anda sebagai <strong>Hadir</strong> telah tercatat secara otomatis di Sekretariat Komisaris.
                </p>
            @else
                <div class="status-badge badge-declined">&#10007; Konfirmasi: TIDAK HADIR</div>
                <h2 style="margin: 0 0 8px; font-size: 18px; color: #0f172a;">Konfirmasi Ketidakhadiran Tercatat</h2>
                <p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.6;">
                    Pemberitahuan bahwa Anda <strong>Berhalangan Hadir</strong> telah dicatat dan diteruskan ke Sekretariat Komisaris.
                </p>
            @endif

            @if($meeting)
                <div class="info-box">
                    <div class="info-row"><span class="info-label">Agenda Rapat</span>: <strong>{{ $meeting->title }}</strong></div>
                    <div class="info-row"><span class="info-label">Peserta</span>: {{ $attendance->name ? "{$attendance->name} ({$attendance->email})" : $attendance->email }}</div>
                    <div class="info-row">
                        <span class="info-label">Tanggal</span>:
                        {{ \Carbon\Carbon::parse($meeting->meeting_date_start)->locale('id')->isoFormat('dddd, D MMMM Y') }}
                        @if($meeting->meeting_date_end && !\Carbon\Carbon::parse($meeting->meeting_date_start)->isSameDay(\Carbon\Carbon::parse($meeting->meeting_date_end)))
                            s.d. {{ \Carbon\Carbon::parse($meeting->meeting_date_end)->locale('id')->isoFormat('dddd, D MMMM Y') }}
                        @endif
                    </div>
                    <div class="info-row">
                        <span class="info-label">Waktu</span>:
                        @if($meeting->start_time)
                            {{ substr((string) $meeting->start_time, 0, 5) }} WIB s.d. {{ $meeting->end_time ? substr((string) $meeting->end_time, 0, 5) . ' WIB' : 'Selesai' }}
                        @else
                            Sesuai Jadwal Undangan
                        @endif
                    </div>
                    <div class="info-row">
                        <span class="info-label">Lokasi / Mode</span>:
                        @if($meeting->confidentiality === 'Rahasia')
                            Sesuai surat undangan resmi ({{ $meeting->meeting_mode }} &bull; Rapat Rahasia)
                        @else
                            {{ $meeting->location }} ({{ $meeting->meeting_mode }})
                        @endif
                    </div>
                </div>
            @endif

            @if($attendance->status === 'declined')
                <div class="reason-box">
                    @if(session('reason_saved'))
                        <div class="alert-success">&#10003; {{ session('reason_saved') }}</div>
                    @endif
                    <div class="reason-title">Keterangan Berhalangan Hadir / Perwakilan (Opsional)</div>
                    <p class="reason-hint">
                        Tuliskan alasan ketidakhadiran 
                    </p>
                    <form method="POST" action="{{ route('meetings.rsvp-reason', ['token' => $attendance->token]) }}">
                        @csrf
                        <textarea
                            id="decline_reason"
                            name="decline_reason"
                            rows="3"
                            maxlength="500"
                            class="reason-textarea"
                            placeholder="Contoh: Dinas luar ke Jakarta, kehadiran diwakilkan oleh Bapak..."
                        >{{ old('decline_reason', $attendance->decline_reason) }}</textarea>
                        @error('decline_reason')
                            <div class="alert-error">{{ $message }}</div>
                        @enderror
                        <div style="text-align: right;">
                            <button type="submit" class="submit-btn">
                                {{ $attendance->decline_reason ? 'Perbarui Keterangan' : 'Simpan Keterangan' }}
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <div style="margin-top: 12px;">
                @if($attendance->status === 'attending')
                    <a href="{{ route('meetings.rsvp', ['token' => $attendance->token, 'status' => 'declined']) }}" class="switch-btn">
                        Ubah Konfirmasi Menjadi Tidak Hadir
                    </a>
                @else
                    <a href="{{ route('meetings.rsvp', ['token' => $attendance->token, 'status' => 'attending']) }}" class="switch-btn">
                        Ubah Konfirmasi Menjadi Hadir
                    </a>
                @endif
            </div>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} Sekretariat Komisaris PT Bumi Siak Pusako. Anda dapat menutup halaman ini.
        </div>
    </div>
</body>
</html>
