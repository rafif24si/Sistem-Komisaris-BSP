<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Ringkasan Capaian Kinerja (KPI) - SIAK Tahun {{ $year }}</title>
    <style>
        @page { margin: 145px 40px 50px 40px; size: A4 portrait; }
        body { font-family: 'Trebuchet MS', Arial, sans-serif; font-size: 9.5pt; line-height: 1.45; color: #000000; margin: 0; padding: 0; }
        header { position: fixed; top: -120px; left: 0; right: 0; height: 110px; }
        footer { position: fixed; bottom: -32px; left: 0; right: 0; height: 24px; font-size: 8pt; color: #222222; border-top: 1px solid #000000; padding-top: 4px; }
        .title-block { text-align: center; margin: 4px 0 14px 0; }
        .doc-title { font-size: 12pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.3px; margin-bottom: 2px; }
        .doc-subtitle { font-size: 10pt; font-weight: bold; margin-bottom: 2px; }
        .doc-period { font-size: 9pt; }
        .section-header { font-size: 10pt; font-weight: bold; margin-top: 14px; margin-bottom: 6px; padding-bottom: 2px; border-bottom: 1.5px solid #000000; }
        .formal-table { width: 100%; border-collapse: collapse; border: 1px solid #000000; font-size: 8pt; margin-bottom: 12px; }
        .formal-table th { background-color: #f0f0f0; font-weight: bold; padding: 5px 5px; border: 1px solid #000000; font-size: 7.5pt; text-transform: uppercase; }
        .formal-table td { padding: 5px 5px; border: 1px solid #000000; vertical-align: top; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .signature-table { width: 100%; margin-top: 22px; border-collapse: collapse; border: none; page-break-inside: avoid; }
        .signature-cell { text-align: center; vertical-align: top; width: 48%; font-size: 9.5pt; }
    </style>
</head>
<body>
    <!-- 1. KOP SURAT RESMI -->
    <header>
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td width="16%" align="left" valign="middle">
                    @if(!empty($skkLogoBase64))
                        <img src="data:image/png;base64,{{ $skkLogoBase64 }}" height="70" style="height: 70px; width: auto;" alt="SKK Migas">
                    @endif
                </td>
                <td width="68%" align="center" valign="middle" style="text-align: center;">
                    <span style="font-size: 13pt; font-weight: bold;">KOMISARIS PT BUMI SIAK PUSAKO</span>
                    <div style="font-size: 8.5pt; line-height: 1.35; margin-top: 3px;">
                        Gedung Surya Dumai Lt. 6 Jalan Jendral Sudirman No. 395, Pekanbaru 28116<br>
                        Telp : (62 0761) 855764 – Fax : (62 0761) 855765 | Website : https://www.bsp.co.id
                    </div>
                </td>
                <td width="16%" align="right" valign="middle" style="text-align: right;">
                    @if(!empty($bspLogoBase64))
                        <img src="data:image/png;base64,{{ $bspLogoBase64 }}" height="78" style="height: 78px; width: auto;" alt="PT BSP">
                    @endif
                </td>
            </tr>
        </table>
        <hr style="border: none; border-top: 2px solid #000000; margin-top: 6px; margin-bottom: 0;">
    </header>

    <footer>
        <table width="100%" border="0" cellpadding="0" cellspacing="0" style="width: 100%; border-collapse: collapse; border: none;">
            <tr>
                <td width="62%" align="left">SIAK (Sistem Informasi Administrasi Komisaris) PT Bumi Siak Pusako</td>
                <td width="38%" align="right">Dicetak: {{ $printedAt }}</td>
            </tr>
        </table>
    </footer>

    <!-- 1. JUDUL LAPORAN -->
    <div class="title-block">
        <div class="doc-title">Laporan Ringkasan Capaian Kinerja (KPI) — SIAK</div>
        <div class="doc-subtitle">Komisaris &amp; Komite Audit PT Bumi Siak Pusako</div>
        <div class="doc-period">Periode Evaluasi: Tahun {{ $year }}</div>
    </div>

    <!-- 2. RINGKASAN EKSEKUTIF STATISTIK -->
    <div class="section-header">I. Ringkasan Eksekutif Statistik Capaian</div>
    <table class="formal-table" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th width="16%" class="text-center">Total Indikator</th>
                <th width="18%" class="text-center">Rata-rata Capaian</th>
                <th width="16%" class="text-center">Tercapai</th>
                <th width="16%" class="text-center">Dalam Proses</th>
                <th width="17%" class="text-center">Perlu Perhatian</th>
                <th width="17%" class="text-center">Belum Tercapai</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center" style="padding: 8px 4px;"><strong style="font-size: 13pt;">{{ $totalKpis }}</strong></td>
                <td class="text-center" style="padding: 8px 4px;"><strong style="font-size: 13pt;">{{ \App\Models\Kpi::formatCleanNumber($avgAchievement) }}%</strong></td>
                <td class="text-center" style="padding: 8px 4px;"><strong style="font-size: 13pt;">{{ $achievedKpis }}</strong></td>
                <td class="text-center" style="padding: 8px 4px;"><strong style="font-size: 13pt;">{{ $inProgressKpis }}</strong></td>
                <td class="text-center" style="padding: 8px 4px;"><strong style="font-size: 13pt;">{{ $needAttentionKpis }}</strong></td>
                <td class="text-center" style="padding: 8px 4px;"><strong style="font-size: 13pt;">{{ $notAchievedKpis ?? 0 }}</strong></td>
            </tr>
        </tbody>
    </table>

    <!-- 3. REKAPITULASI PER KATEGORI -->
    <div class="section-header">II. Rekapitulasi Capaian per Kategori KPI</div>
    <table class="formal-table" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th width="5%" class="text-center">No</th>
                <th width="47%">Kategori Indikator Kinerja</th>
                <th width="16%" class="text-center">Total Indikator</th>
                <th width="16%" class="text-center">Tercapai</th>
                <th width="16%" class="text-right">Rata-rata Capaian</th>
            </tr>
        </thead>
        <tbody>
            @forelse($categoryStats as $cat)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td style="font-weight: bold;">{{ $cat['name'] }}</td>
                    <td class="text-center">{{ $cat['total'] }} Indikator</td>
                    <td class="text-center" style="font-weight: bold;">{{ $cat['achieved'] }} / {{ $cat['total'] }}</td>
                    <td class="text-right" style="font-weight: bold;">{{ \App\Models\Kpi::formatCleanNumber($cat['avgPct']) }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center" style="color: #444444; padding: 10px; font-style: italic;">Belum ada kategori indikator pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- 4. TABEL DETAIL KPI -->
    <div class="section-header">III. Rincian Capaian Seluruh Indikator Kinerja (KPI)</div>
    <table class="formal-table" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th width="4%" class="text-center">No</th>
                <th width="24%">Indikator Kinerja</th>
                <th width="14%">Kategori</th>
                <th width="11%" class="text-center">Target &amp; Satuan</th>
                <th width="10%" class="text-center">Realisasi</th>
                <th width="8%" class="text-center">Capaian</th>
                <th width="8%" class="text-center">Polaritas</th>
                <th width="10%" class="text-center">Status</th>
                <th width="11%">Catatan Evaluasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($kpis as $kpi)
                @php
                    $unitName = $kpi->kpiUnit?->name ?: ($kpi->unit === '%' ? 'Persen' : $kpi->unit);
                    $pctVal = \App\Models\Kpi::calculatePercentage((float) $kpi->target_value, (float) $kpi->realization_value);
                    $autoPol = \App\Models\Kpi::resolveAutomaticPolarity((float) $kpi->target_value, (float) $kpi->realization_value);
                @endphp
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td style="font-weight: bold;">{{ $kpi->title }}</td>
                    <td>{{ $kpi->category }}</td>
                    <td class="text-center" style="white-space: nowrap;">{{ \App\Models\Kpi::formatCleanNumber($kpi->target_value) }} {{ $unitName }}</td>
                    <td class="text-center" style="white-space: nowrap; font-weight: bold;">{{ \App\Models\Kpi::formatCleanNumber($kpi->realization_value) }} {{ $unitName }}</td>
                    <td class="text-center" style="font-weight: bold;">{{ \App\Models\Kpi::formatCleanNumber($pctVal) }}%</td>
                    <td class="text-center">{{ $autoPol === 'positive' ? 'Positif' : 'Negatif' }}</td>
                    <td class="text-center" style="font-weight: bold;">{{ $kpi->status }}</td>
                    <td style="font-size: 7.5pt;">{{ $kpi->notes ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="color: #444444; padding: 14px; font-style: italic;">Belum ada indikator kinerja yang tercatat pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- 5. BLOK TANDA TANGAN RESMI -->
    <div style="page-break-inside: avoid; margin-top: 18px;">
        <table class="signature-table">
            <tr>
                <td class="signature-cell" style="width: 52%;"></td>
                <td class="signature-cell" style="width: 48%;">
                    <div>Pekanbaru, {{ now()->locale('id')->isoFormat('D MMMM Y') }}</div>
                    <div style="font-weight: bold; margin-top: 3px;">PT Bumi Siak Pusako</div>
                    <div style="height: 58px;"></div>
                    <div style="font-weight: bold; text-decoration: underline;">{{ \App\Models\User::resolveFormalSignerName($printedBy ?? null) }}</div>
                    <div style="font-size: 8.5pt; color: #222222;">{{ $signerTitle ?? 'Komisaris' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $text = "Halaman {PAGE_NUM} dari {PAGE_COUNT}";
            $font = $fontMetrics->get_font("sans-serif", "normal");
            $pdf->page_text(495, 810, $text, $font, 8.5, array(0.2, 0.2, 0.2));
        }
    </script>
</body>
</html>
