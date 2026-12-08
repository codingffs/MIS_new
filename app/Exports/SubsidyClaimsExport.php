<?php

namespace App\Exports;

use App\Models\SubsidyClaim;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SubsidyClaimsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function collection()
    {
        return SubsidyClaim::orderBy('sr_no')->get();
    }

    public function headings(): array
    {
        return [
            'Sr No.',
            'Firm Name',
            'Loan Amount',
            'Subsidy Amount',
            'Fees Amount',
            'Expenses',
            'Action 1',
            'Date 1',
            'Action 2',
            'Date 2',
            'Action 3',
            'Date 3',
            'Action 4',
            'Date 4',
        ];
    }

    public function map($row): array
    {
        return [
            $row->sr_no,
            $row->firm_name,
            $row->loan_amount,
            $row->subsidy_amount,
            $row->fees_amount,
            $row->expenses_amount,
            $row->action_1,
            $row->action_1_date?->format('d-m-Y'),
            $row->action_2,
            $row->action_2_date?->format('d-m-Y'),
            $row->action_3,
            $row->action_3_date?->format('d-m-Y'),
            $row->action_4,
            $row->action_4_date?->format('d-m-Y'),
        ];
    }
}
