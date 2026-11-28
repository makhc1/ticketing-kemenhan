<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        .header { border-bottom: 2px solid #991b1b; padding-bottom: 10px; margin-bottom: 14px; }
        .kop-table { width: 100%; border-collapse: collapse; margin: 0; }
        .kop-table td { border: none; padding: 0; vertical-align: middle; background: transparent !important; }
        .logo-cell { width: 58px; }
        .agency { font-size: 12px; font-weight: bold; color: #991b1b; letter-spacing: 0.4px; }
        .unit { font-size: 10px; color: #334155; margin-top: 2px; }
        .title { font-size: 14px; font-weight: bold; margin-top: 10px; }
        .meta { font-size: 9px; color: #475569; margin-top: 2px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data-table th { background: #991b1b; color: #ffffff; text-align: left; padding: 6px 8px; font-size: 9px; text-transform: uppercase; }
        table.data-table td { border: 1px solid #cbd5e1; padding: 5px 8px; vertical-align: top; }
        table.data-table tr:nth-child(even) td { background: #f8fafc; }
    </style>
</head>
<body>
    @php
        $logoPath = public_path('images/logo_kemhan.png');
        $logoData = file_exists($logoPath) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath)) : null;
    @endphp
    <div class="header">
        <table class="kop-table">
            <tr>
                @if($logoData)
                    <td class="logo-cell">
                        <img src="{{ $logoData }}" alt="Logo Kemhan" width="50" height="50">
                    </td>
                @endif
                <td>
                    <div class="agency">KEMENTERIAN PERTAHANAN REPUBLIK INDONESIA</div>
                    <div class="unit">DIREKTORAT JENDERAL KEKUATAN PERTAHANAN - APLIKASI MANAJEMEN SERVIS HARDWARE</div>
                </td>
            </tr>
        </table>
        <div class="title">{{ $title }}</div>
        <div class="meta">Periode: {{ $periodLabel }} | Dicetak: {{ $generatedAt }}</div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                @foreach($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($keys as $key)
                        <td>{{ $row[$key] ?? '-' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}" style="text-align: center; color: #64748b; padding: 14px;">Tidak ada data untuk periode yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
