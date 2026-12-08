<?php

namespace App\Exports;

use App\Models\ElectricDutyApplication;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ElectricDutyExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function collection()
    {
        return ElectricDutyApplication::orderBy('sr_no')->get();
    }

    public function headings(): array
    {
        return [
            'Sr No.',
            'Firm Name',
            'Status',
            'Application No.',
            'Submission Date',
            'Type',
            'LT/HT',
            'Fee Amount',
            'Process By',
            'Outward By',
            'Query Note',
        ];
    }

    public function map($row): array
    {
        return [
            $row->sr_no,
            $row->firm_name,
            $row->status,
            $row->application_no,
            $row->submission_date?->format('d-m-Y'),
            $row->application_type,
            $row->connection_type,
            $row->fee_amount,
            $row->process_by,
            $row->outward_by,
            $row->query_note,
        ];
    }
}
