<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 32px 38px; }
        body { font-family: "Helvetica", "Arial", sans-serif; color: #0f172a; font-size: 11px; line-height: 1.5; }
        .letterhead { border-bottom: 3px double #0e7490; padding-bottom: 12px; margin-bottom: 18px; }
        .letterhead table { width: 100%; border-collapse: collapse; }
        .letterhead td { vertical-align: middle; }
        .emblem { width: 64px; height: 64px; border: 2px solid #0e7490; border-radius: 50%; text-align: center; color: #0e7490; font-weight: bold; font-size: 10px; line-height: 1.2; padding-top: 18px; }
        .ministry { text-align: center; }
        .ministry .line-1 { font-size: 13px; font-weight: bold; letter-spacing: 0.5px; text-transform: uppercase; }
        .ministry .line-2 { font-size: 15px; font-weight: bold; text-transform: uppercase; margin-top: 2px; }
        .ministry .line-3 { font-size: 10px; color: #475569; margin-top: 4px; }
        h1 { text-align: center; font-size: 16px; text-transform: uppercase; letter-spacing: 1px; margin: 18px 0 2px; color: #0e7490; }
        .doc-number { text-align: center; font-size: 12px; margin-bottom: 18px; color: #334155; }
        .section-title { background: #e0f2fe; color: #0c4a6e; font-weight: bold; padding: 6px 10px; margin: 16px 0 8px; border-left: 4px solid #0e7490; text-transform: uppercase; font-size: 10px; letter-spacing: 0.5px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data td { padding: 5px 8px; vertical-align: top; border-bottom: 1px solid #e2e8f0; }
        table.data td.label { width: 32%; color: #475569; font-weight: bold; }
        .note { border: 1px solid #bae6fd; background: #f0f9ff; padding: 10px 12px; margin-top: 16px; font-size: 10px; color: #0c4a6e; }
        .signature { width: 100%; margin-top: 34px; border-collapse: collapse; }
        .signature td { width: 50%; vertical-align: top; font-size: 11px; }
        .signature .box { text-align: center; padding: 0 18px; }
        .signature .stamp { height: 58px; margin: 6px auto; border: 1px dashed #94a3b8; width: 130px; color: #94a3b8; font-size: 9px; padding-top: 22px; }
        .signature .name { font-weight: bold; text-decoration: underline; margin-top: 4px; }
        .footer { position: fixed; bottom: -10px; left: 0; right: 0; text-align: center; font-size: 8px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 6px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 8px; background: #dcfce7; color: #166534; font-weight: bold; font-size: 9px; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="letterhead">
        <table>
            <tr>
                <td style="width: 76px;"><div class="emblem">SIMKPL</div></td>
                <td class="ministry">
                    <div class="line-1">Republik Indonesia</div>
                    <div class="line-2">Kementerian Perhubungan</div>
                    <div class="line-1">Direktorat Jenderal Perhubungan Laut</div>
                    <div class="line-3">{{ $issuedBy }}</div>
                </td>
                <td style="width: 76px; text-align: right; font-size: 9px; color: #64748b;">
                    Sistem Informasi<br>Manajemen Kapal<br>dan Pelabuhan
                </td>
            </tr>
        </table>
    </div>

    <h1>{{ $title }}</h1>
    <div class="doc-number">Nomor: {{ $documentNumber }} &nbsp;&bull;&nbsp; <span class="badge">{{ $statusLabel }}</span></div>

    <div class="section-title">Identitas Kapal</div>
    <table class="data">
        <tr>
            <td class="label">Nama Kapal</td>
            <td>{{ $vesselName }}</td>
            <td class="label">Bendera</td>
            <td>{{ $flag }}</td>
        </tr>
        <tr>
            <td class="label">Nomor IMO</td>
            <td>{{ $imo }}</td>
            <td class="label">Call Sign</td>
            <td>{{ $callSign }}</td>
        </tr>
        <tr>
            <td class="label">Pemilik / Operator</td>
            <td>{{ $owner }}</td>
            <td class="label">Nakhoda</td>
            <td>{{ $master }}</td>
        </tr>
        <tr>
            <td class="label">Pelabuhan Terkait</td>
            <td>{{ $portName }}</td>
            <td class="label">Jenis Dokumen</td>
            <td>{{ $typeLabel }}</td>
        </tr>
    </table>

    <div class="section-title">Masa Berlaku dan Penerbitan</div>
    <table class="data">
        <tr>
            <td class="label">Tanggal Terbit</td>
            <td>{{ $issuedAt }}</td>
            <td class="label">Tanggal Berakhir</td>
            <td>{{ $expiresAt }}</td>
        </tr>
        <tr>
            <td class="label">Diterbitkan Oleh</td>
            <td colspan="3">{{ $issuedBy }}</td>
        </tr>
        @if ($movementNumber)
            <tr>
                <td class="label">Terkait SPB</td>
                <td colspan="3">{{ $movementNumber }}</td>
            </tr>
        @endif
    </table>

    <div class="note">
        {{ $notes ?: 'Dokumen ini diterbitkan secara elektronik melalui Sistem Informasi Manajemen Kapal dan Pelabuhan (SIMKPL). Keabsahan dokumen dapat diverifikasi pada kantor penerbit.' }}
    </div>

    <table class="signature">
        <tr>
            <td>
                <div class="box">
                    <div>Petugas Penerbit,</div>
                    <div class="stamp">Stempel Digital</div>
                    <div class="name">{{ $issuerName }}</div>
                    <div>NIP. {{ $issuerNip }}</div>
                </div>
            </td>
            <td>
                <div class="box">
                    <div>Nakhoda / Agen Pelayaran,</div>
                    <div class="stamp">Tanda Tangan</div>
                    <div class="name">{{ $master }}</div>
                    <div>Untuk kapal {{ $vesselName }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dokumen elektronik SIMKPL &bull; Dicetak pada {{ $generatedAt }} &bull; Kantor Kesyahbandaran dan Otoritas Pelabuhan
    </div>
</body>
</html>
