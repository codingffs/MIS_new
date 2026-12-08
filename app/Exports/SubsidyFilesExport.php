<?php

namespace App\Exports;

use App\Models\SubsidyFile;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SubsidyFilesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function collection()
    {
        return SubsidyFile::with(['firm', 'handlingPerson'])->orderBy('sr_no')->get();
    }

    public function headings(): array
    {
        return [
            'Sr No.',
            'File No.',
            'Priority',
            'Inward Date',
            'Firm Name',
            'Main Stage',
            'Sub-Stage',
            'Handling Person',
            'Scheme',
            'Bank',
            'Branch',
            'Loan Amount',
            'Project Cost (Lakhs)',
            'Sanction Date',
            'Account No.',
            '1st Disb. Date',
            'Owner / Contact',
            'Phone',
            'Application No.',
            'Govt. Office',
            'Current Stage',
            'Next Stage Target',
            'Target Date',
            'Remark',
        ];
    }

    public function map($file): array
    {
        return [
            $file->sr_no,
            $file->file_no,
            $file->priority_type,
            $file->inward_date?->format('d-m-Y'),
            $file->firm?->name,
            $file->main_stage,
            $file->sub_stage,
            $file->handlingPerson?->name ?? $file->handling_person_name,
            $file->scheme,
            $file->bank_name,
            $file->bank_branch,
            $file->loan_amount,
            $file->project_cost_lakhs,
            $file->loan_sanction_date?->format('d-m-Y'),
            $file->account_no,
            $file->first_disbursement_date?->format('d-m-Y'),
            $file->firm?->owner_name,
            $file->firm?->owner_phone,
            $file->application_no,
            $file->government_office,
            $file->current_stage,
            $file->next_stage_target,
            $file->target_date?->format('d-m-Y') ?? $file->target_date_raw,
            $file->remark,
        ];
    }
}
