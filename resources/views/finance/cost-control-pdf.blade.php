<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #222; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        p.sub { color: #555; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #ddd; padding: 7px 8px; text-align: left; }
        th { background: #f2f2f2; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Cost Control Proyek — PT Tagamon Artha Selaras</h1>
    <p class="sub">
        Proyek: <strong>{{ $summary['proyek']->nama }}</strong> •
        Nilai Kontrak Efektif: Rp {{ number_format($summary['contract_value'], 0, ',', '.') }} •
        Progres Fisik Resmi: {{ $summary['physical_progress'] }}%
    </p>

    <table>
        <thead>
            <tr>
                <th>Kategori Biaya</th>
                <th class="right">Budget (RAB)</th>
                <th class="right">Open Commitment</th>
                <th class="right">Actual Cost</th>
                <th class="right">Variance (Sisa)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($summary['by_category'] as $cat => $row)
                <tr>
                    <td>{{ strtoupper($cat) }}</td>
                    <td class="right">Rp {{ number_format($row['budget'], 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($row['commitment'], 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($row['actual'], 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($row['variance'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr>
                <th>TOTAL PROYEK</th>
                <th class="right">Rp {{ number_format($summary['budget_total'], 0, ',', '.') }}</th>
                <th class="right">Rp {{ number_format($summary['commitment_total'], 0, ',', '.') }}</th>
                <th class="right">Rp {{ number_format($summary['actual_total'], 0, ',', '.') }}</th>
                <th class="right">Rp {{ number_format($summary['remaining_budget'], 0, ',', '.') }}</th>
            </tr>
        </tbody>
    </table>
</body>
</html>
