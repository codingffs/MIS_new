<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Subsidy Files Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h2 { margin: 0 0 4px 0; font-size: 15px; color: #312e81; }
        p.meta { margin: 0 0 12px 0; font-size: 9px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        th { background-color: #eef2ff; color: #312e81; font-weight: bold; }
        tr:nth-child(even) { background-color: #f8fafc; }
    </style>
</head>
<body>
    <h2>Subsidy MIS - Master Files Report</h2>
    <p class="meta">Generated on {{ now()->format('d-M-Y H:i') }} | Total Records: {{ $files->count() }}</p>
    <table>
        <thead>
            <tr>
                <th>File No.</th>
                <th>Firm Name</th>
                <th>Scheme</th>
                <th>Main Stage</th>
                <th>Sub-Stage</th>
                <th>Handler</th>
                <th>Loan (₹)</th>
                <th>Govt. Office</th>
                <th>Target Date</th>
            </tr>
        </thead>
        <tbody>
            @foreach($files as $file)
                <tr>
                    <td>{{ $file->file_no }}</td>
                    <td>{{ $file->firm?->name }}</td>
                    <td>{{ $file->scheme }}</td>
                    <td>{{ $file->main_stage }}</td>
                    <td>{{ $file->sub_stage }}</td>
                    <td>{{ $file->handlingPerson?->name ?? $file->handling_person_name }}</td>
                    <td>{{ $file->loan_amount ? number_format((float) $file->loan_amount, 0) : '-' }}</td>
                    <td>{{ $file->government_office ?? '-' }}</td>
                    <td>{{ $file->target_date?->format('d-M-Y') ?? ($file->target_date_raw ?? '-') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
