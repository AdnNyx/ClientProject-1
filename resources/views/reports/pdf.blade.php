<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Resmi PKB — {{ $inspection->inspection_code }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 15mm;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5pt;
            color: #181a20;
            background-color: #ffffff;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        .mono {
            font-family: "DejaVu Sans Mono", monospace;
        }

        .kop {
            width: 100%;
            border-bottom: 2px solid #181a20;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .kop td {
            vertical-align: middle;
        }

        .kop-badge {
            width: 42px;
            height: 42px;
            border: 2px solid #181a20;
            text-align: center;
            font-weight: bold;
            font-size: 10pt;
            line-height: 42px;
        }

        .title-block {
            text-align: center;
            margin-bottom: 12px;
        }

        .title-block h1 {
            font-size: 11pt;
            margin: 0 0 3px 0;
            text-transform: uppercase;
        }

        .title-block p {
            margin: 0;
            font-size: 8.5pt;
            color: #555e6d;
        }

        .info-box {
            width: 100%;
            border: 1px solid #eaecef;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .info-box td {
            padding: 5px 8px;
            font-size: 8.5pt;
            vertical-align: top;
            border: 1px solid #eaecef;
        }

        .muted {
            color: #707a8a;
        }

        .decision-box {
            width: 100%;
            border: 1px solid #cdd1d6;
            background-color: #fafafa;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .decision-box td {
            padding: 8px 10px;
            vertical-align: middle;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-layak {
            background-color: #e6f9f1;
            color: #0a8a56;
            border: 1px solid #0ecb81;
        }

        .badge-perhatian {
            background-color: #fef7db;
            color: #8f6a00;
            border: 1px solid #f0b90b;
        }

        .badge-tidak {
            background-color: #fdecef;
            color: #b91c32;
            border: 1px solid #f6465d;
        }

        table.tire-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        table.tire-table thead {
            display: table-header-group;
        }

        table.tire-table tr {
            page-break-inside: avoid;
        }

        table.tire-table th {
            background-color: #fafafa;
            border: 1px solid #cdd1d6;
            padding: 6px 6px;
            font-size: 7.5pt;
            text-transform: uppercase;
            text-align: left;
        }

        table.tire-table td {
            border: 1px solid #cdd1d6;
            padding: 6px 6px;
            font-size: 8pt;
            vertical-align: top;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .notes-cell {
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        .summary-box {
            border: 1px solid #eaecef;
            padding: 8px 10px;
            margin-bottom: 18px;
            font-size: 8.5pt;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
        }

        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5pt;
        }

        .sig-space {
            height: 48px;
        }
    </style>
</head>
<body>
    @php
        $overallValue = $inspection->overall_status->value;
        $overallBadgeClass = match ($overallValue) {
            'LAYAK' => 'badge-layak',
            'PERLU_PERHATIAN' => 'badge-perhatian',
            default => 'badge-tidak',
        };
        $overallLabel = match ($overallValue) {
            'PERLU_PERHATIAN' => 'PERLU PERHATIAN',
            'TIDAK_LAYAK' => 'TIDAK LAYAK',
            default => 'LAYAK',
        };
    @endphp

    <table class="kop">
        <tr>
            <td style="width: 50px;">
                <div class="kop-badge mono">PKB</div>
            </td>
            <td>
                <div style="font-size: 7.5pt; text-transform: uppercase; color: #707a8a;">Pemerintah Daerah &bull; Dinas Perhubungan</div>
                <div style="font-size: 10.5pt; font-weight: bold; text-transform: uppercase;">Unit Pelaksana Teknis Pengujian Kendaraan Bermotor (UPT PKB)</div>
                <div style="font-size: 7.5pt; color: #707a8a;">Sistem Digitalisasi Pemeriksaan Kondisi Fisik Ban Kendaraan Bermotor</div>
            </td>
            <td class="text-right mono" style="width: 155px;">
                <div style="font-size: 7pt; text-transform: uppercase; color: #707a8a;">Kode Dokumen Uji</div>
                <div style="font-size: 9.5pt; font-weight: bold;">{{ $inspection->inspection_code }}</div>
            </td>
        </tr>
    </table>

    <div class="title-block">
        <h1>Laporan Hasil Pemeriksaan Fisik Kondisi Ban Kendaraan Bermotor</h1>
        <p class="mono">Waktu Pengesahan: {{ $inspection->inspected_at?->format('d M Y, H:i') }} WIB</p>
    </div>

    <table class="info-box">
        <tr>
            <td style="width: 50%;">
                <div><span class="muted">Nomor Uji (KIR):</span> <strong class="mono">{{ $inspection->vehicle?->test_number ?? '-' }}</strong></div>
                <div><span class="muted">Nomor Polisi (TNKB):</span> <strong class="mono">{{ $inspection->vehicle?->plate_number ?? '-' }}</strong></div>
                <div><span class="muted">Nomor Rangka (VIN):</span> <span class="mono">{{ $inspection->vehicle?->chassis_number ?? '-' }}</span></div>
            </td>
            <td style="width: 50%;">
                <div><span class="muted">Kategori Kendaraan:</span> <strong>{{ $inspection->vehicle?->vehicle_category?->label() ?? '-' }}</strong></div>
                <div><span class="muted">Merek / Tipe / Tahun:</span> {{ $inspection->vehicle?->brand ?? '-' }} {{ $inspection->vehicle?->model ?? '' }} ({{ $inspection->vehicle?->manufacture_year ?? '-' }})</div>
                <div><span class="muted">Konfigurasi Roda:</span> <span class="mono">{{ $inspection->vehicle?->axle_count ?? '-' }} Sumbu / {{ $inspection->vehicle?->tire_count ?? '-' }} Roda</span></div>
            </td>
        </tr>
    </table>

    <table class="decision-box">
        <tr>
            <td style="width: 42%;">
                <div style="font-size: 7.5pt; text-transform: uppercase; color: #707a8a; margin-bottom: 4px;">Keputusan Status Kelayakan Akhir</div>
                <span class="badge {{ $overallBadgeClass }}" style="font-size: 9.5pt; padding: 4px 10px;">{{ $overallLabel }}</span>
            </td>
            <td class="text-right" style="width: 58%; font-size: 8pt;">
                <div style="font-size: 7.5pt; text-transform: uppercase; color: #707a8a; font-weight: bold;">Referensi Standar Historis (Snapshot)</div>
                <div class="mono">
                    Tapak Min: <strong>{{ $snapshot['min_tread_depth_mm'] ?? '-' }} mm</strong> |
                    Peringatan: <strong>{{ $snapshot['warning_tread_depth_mm'] ?? '-' }} mm</strong>
                </div>
                <div class="mono">
                    Tekanan Ideal: <strong>{{ $snapshot['min_pressure_psi'] ?? '-' }}–{{ $snapshot['max_pressure_psi'] ?? '-' }} PSI</strong>
                    (&plusmn;{{ $snapshot['pressure_tolerance_percent'] ?? '-' }}%: {{ $snapshot['low_tolerance_psi'] ?? '-' }}–{{ $snapshot['high_tolerance_psi'] ?? '-' }})
                </div>
            </td>
        </tr>
    </table>

    <table class="tire-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 24px;">No</th>
                <th style="width: 90px;">Posisi Ban</th>
                <th class="text-right" style="width: 85px;">Tekanan</th>
                <th class="text-right" style="width: 56px;">Tapak</th>
                <th style="width: 105px;">Sidewall</th>
                <th class="text-center" style="width: 82px;">Status</th>
                <th>Keterangan Evaluasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sortedItems as $idx => $item)
                @php
                    $itemVal = $item->item_status->value;
                    $itemBadge = match ($itemVal) {
                        'LAYAK' => 'badge-layak',
                        'PERLU_PERHATIAN' => 'badge-perhatian',
                        default => 'badge-tidak',
                    };
                    $itemLabel = match ($itemVal) {
                        'PERLU_PERHATIAN' => 'PERLU PERHATIAN',
                        'TIDAK_LAYAK' => 'TIDAK LAYAK',
                        default => 'LAYAK',
                    };
                @endphp
                <tr>
                    <td class="text-center mono">{{ $idx + 1 }}</td>
                    <td>
                        <strong class="mono">{{ $item->tire_position->value }}</strong><br>
                        <span style="font-size: 7pt; color: #707a8a;">{{ $item->tire_position->label() }}</span>
                    </td>
                    <td class="text-right mono">
                        <strong>{{ number_format((float) $item->pressure_psi, 2) }} PSI</strong><br>
                        <span style="font-size: 7pt; color: #707a8a;">{{ number_format((float) $item->pressure_kpa, 2) }} kPa</span>
                    </td>
                    <td class="text-right mono"><strong>{{ number_format((float) $item->tread_depth_mm, 2) }} mm</strong></td>
                    <td>{{ $item->sidewall_condition->label() }}</td>
                    <td class="text-center">
                        <span class="badge {{ $itemBadge }}" style="font-size: 7pt;">{{ $itemLabel }}</span>
                    </td>
                    <td class="notes-cell">{{ $item->evaluation_notes ?? 'Memenuhi standar kelayakan.' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary-box">
        <div style="font-size: 7.5pt; text-transform: uppercase; color: #707a8a; font-weight: bold; margin-bottom: 3px;">
            Catatan Pemeriksaan Petugas
        </div>
        <div class="notes-cell">{{ $inspection->summary_notes ?: 'Tidak ada catatan tambahan dari petugas penguji.' }}</div>
    </div>

    <table class="signature-table">
        <tr>
            <td>
                <div class="muted">Mengetahui,</div>
                <div><strong>Kepala Unit / Supervisor PKB</strong></div>
                <div class="sig-space"></div>
                <div><u>( ................................................ )</u></div>
                <div class="mono muted" style="font-size: 7.5pt;">NIP. ........................................</div>
            </td>
            <td>
                <div class="muted">Disahkan pada {{ $inspection->inspected_at?->format('d M Y') }},</div>
                <div><strong>Petugas Penguji Kendaraan Bermotor</strong></div>
                <div class="sig-space"></div>
                <div><u><strong>{{ $inspection->inspector?->name ?? '-' }}</strong></u></div>
                <div class="mono muted" style="font-size: 7.5pt;">NIP/NRP: {{ $inspection->inspector?->nip_nrp ?? '—' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
