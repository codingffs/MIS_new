<?php

namespace Database\Seeders;

use App\Models\DropdownOption;
use App\Models\Firm;
use App\Models\SubsidyFile;
use App\Models\User;
use App\Services\ExcelDataImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seed Dropdown Options for searchable Select2-style dropdowns
        $dropdowns = [
            'firm_status' => ['New', 'Follow-Up', 'Interested', 'Converted', 'Lost'],
            'priority_type' => ['Regular', 'Offline-Urgent', 'Direct follow-up', 'Normal'],
            'main_stage' => [
                'Application', 'Claim', 'Advance Claim', 'Application-Offline',
                'Registration Application', 'File Complete', '5 year Completed',
            ],
            'sub_stage' => [
                'Paper Pending', 'Paper Checking Pending', 'Doc Sign Pending', 'Process Pending',
                'Application Process', 'Query reply pending', 'Query For Outward', 'Outward',
                'Outward/ PT pending', 'Not Due', 'Claim Not Due', 'Claim Process', 'Claim Outward',
                '5 year Complete', '5 year Comp./ PT Pend.', 'Hold', 'Inward Pending',
                'Production Not started', 'Client Clarity Pending', 'Approved', 'File Complete', 'Pending',
            ],
            'scheme' => [
                'ANMSME-2022', 'GOGTP-2024', 'SSSTVC-2019', 'GIP-2026', 'GIP-2026 & EDE',
                'Electric Duty', 'IP MSME-20 (Claim)', 'ANMSME-2022 & EDE', 'GOGTP-2024 + EDE',
            ],
            'government_office' => [
                'Surat DIC', 'Navsari DIC', 'Bharuch DIC', 'Valsad DIC', 'Gandhinagar HO',
            ],
            'bank' => [
                'HDFC Bank Ltd.', 'Bank of Baroda', 'SIDBI Bank', 'ICICI Bank Ltd.',
                'Central Bank of India', 'Union Bank of India', 'Canara Bank',
                'State Bank of India (SBI)', 'Punjab National Bank', 'Axis Bank Ltd.',
                'Yes Bank Ltd.', 'Kotak Mahindra Bank', 'Indian Bank', 'Indian Overseas Bank',
                'UCO Bank', 'Bank of Maharashtra', 'IDBI Bank', 'Federal Bank',
                'The Varachha Co-Op. Bank Ltd.', 'The Surat People\'s Co-Op. Bank Ltd.',
                'The Kalupur Commercial Co-Op. Bank Ltd.', 'TJSB Sahakari Bank Ltd.',
                'The Sarvodaya Sahakari Bank Ltd.', 'The Saraswat Co-operative Bank Ltd.',
                'Baroda Gujarat Gramin Bank', 'Rajkot Nagarik Sahakari Bank Ltd.',
                'Akhand Anand Co-Op. Bank Ltd.', 'Cosmos Co-Op. Bank Ltd.',
                'Prime Co-Op. Bank Ltd.', 'Surat National Co-Op. Bank Ltd.',
                'Self Finance',
            ],
        ];

        foreach ($dropdowns as $category => $labels) {
            foreach ($labels as $label) {
                DropdownOption::firstOrCreate(['category' => $category, 'label' => $label]);
            }
        }

        // Admin Account
        User::firstOrCreate(
            ['email' => 'admin@subsidymis.local'],
            [
                'name' => 'Admin Manager',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'phone' => '9825000000',
                'can_access_firms' => true,
                'can_access_subsidy_files' => true,
                'can_access_users' => true,
            ]
        );

        // Handling Persons from Excel
        $handlers = [
            'Harshita Shukla',
            'Komal Rathod',
            'Dharmik Kajavadra',
            'Shailesh Chotaliya',
            'Tulshi Upadhyay',
            'Yash Chavda',
            'Bhavesh Patel',
        ];
        foreach ($handlers as $name) {
            ExcelDataImporter::resolveHandler($name);
        }

        // Marketing Persons from Excel
        $marketingUsers = [
            ['name' => 'Manish Pandey', 'email' => 'manish.pandey@subsidymis.local', 'phone' => '8000966661'],
            ['name' => 'Sumit Tiwari', 'email' => 'sumit.tiwari@subsidymis.local', 'phone' => '9265353253'],
            ['name' => 'Harshal Soni', 'email' => 'harshal.soni@subsidymis.local', 'phone' => '9913454053'],
        ];

        $marketingMap = [];
        foreach ($marketingUsers as $m) {
            $marketingMap[$m['name']] = User::firstOrCreate(
                ['email' => $m['email']],
                [
                    'name' => $m['name'],
                    'password' => Hash::make('password'),
                    'role' => 'marketing',
                    'phone' => $m['phone'],
                ]
            );
        }

        // Seed Pipeline Leads (unified in firms table)
        $pipelineClients = [
            [
                'name' => 'Aerotex Fab LLP',
                'owner_phone' => '9825100101',
                'status' => 'Follow-Up',
                'project_cost' => 24000000,
                'ref_name' => 'Sumit',
                'marketing_person' => 'Sumit Tiwari',
                'notes' => 'GOGTP-24 Application inquiry, documents under collection.',
            ],
            [
                'name' => 'Kalathiya Textile',
                'owner_phone' => '9825100202',
                'status' => 'Interested',
                'project_cost' => 17500000,
                'ref_name' => 'Sumit',
                'marketing_person' => 'Sumit Tiwari',
                'notes' => 'Production started, Sumit under follow up.',
            ],
            [
                'name' => 'Laxmi Retail',
                'owner_phone' => '9054260055',
                'status' => 'New',
                'project_cost' => 12000000,
                'ref_name' => 'New Viral Reff',
                'marketing_person' => 'Manish Pandey',
                'notes' => 'GIP-2026 25% Capital & 7% Interest inquiry.',
            ],
        ];

        foreach ($pipelineClients as $c) {
            Firm::updateOrCreate(
                ['name' => $c['name']],
                [
                    'owner_name' => $c['name'],
                    'owner_phone' => $c['owner_phone'],
                    'contact_person' => $c['name'],
                    'contact_phone' => $c['owner_phone'],
                    'status' => $c['status'],
                    'project_cost' => $c['project_cost'],
                    'ref_name' => $c['ref_name'],
                    'marketing_person_id' => $marketingMap[$c['marketing_person']]->id ?? null,
                    'notes' => $c['notes'],
                ]
            );
        }

        // Seed Representative Subsidy Files if table is empty
        if (SubsidyFile::count() === 0) {
            $sampleFiles = [
                [
                    'sr_no' => 1, 'file_no' => '098/2025', 'priority_type' => 'Regular', 'inward_date' => '2025-03-07',
                    'firm_name' => 'Aakash Fab', 'owner_name' => 'Gautik Sorathiya', 'owner_phone' => '8980388377',
                    'main_stage' => 'Claim', 'sub_stage' => 'Not Due', 'handling_person' => 'Harshita Shukla',
                    'scheme' => 'ANMSME-2022', 'bank_name' => 'The Saraswat Co-operative Bank Ltd.', 'bank_branch' => 'Surat Branch',
                    'loan_amount' => 18288000, 'loan_sanction_date' => '2022-07-27',
                    'product' => 'Atmanirbhar-2022 - 5% Interest Subsidy & 10% Capital Subsidy',
                    'account_no' => '910000000042638', 'first_disbursement_date' => '2022-09-28',
                    'registered_email' => 'Aakashfab110@outlook.com', 'portal_username' => 'Aakashfab110@outlook.com',
                    'application_no' => 'Offline', 'government_office' => 'Surat DIC',
                    'current_stage' => 'CLAIM', 'next_stage_target' => 'NOT DUE', 'target_date' => null, 'fee_rate' => '0.035',
                ],
                [
                    'sr_no' => 2, 'file_no' => '103/2025', 'priority_type' => 'Regular', 'inward_date' => '2025-07-16',
                    'firm_name' => 'Allhabad Sand', 'owner_name' => 'Bhavin Shah', 'owner_phone' => '6358849229',
                    'main_stage' => 'Application', 'sub_stage' => 'Outward', 'handling_person' => 'Harshita Shukla',
                    'scheme' => 'ANMSME-2022', 'bank_name' => 'Union Bank of India', 'bank_branch' => 'Georgetown Branch',
                    'loan_amount' => 34000000, 'loan_sanction_date' => '2024-11-25',
                    'product' => 'Atmanirbhar-2022 - 5% Interest Subsidy & 10% Capital Subsidy',
                    'account_no' => '53326390000006', 'first_disbursement_date' => '2024-11-28',
                    'registered_email' => 'allahabadsands0103@outlook.com', 'portal_username' => 'allahabadsands0103@outlook.com',
                    'government_office' => 'Surat DIC', 'current_stage' => 'AO', 'next_stage_target' => 'ADVANCE CLAIM', 'target_date' => '2026-06-30', 'fee_rate' => '0.07',
                ],
                [
                    'sr_no' => 7, 'file_no' => '085/2025', 'priority_type' => 'Regular', 'inward_date' => '2025-05-21',
                    'firm_name' => 'Anjali Tex', 'owner_name' => 'Chenisbhai Patel', 'owner_phone' => '7043623611',
                    'main_stage' => 'Application', 'sub_stage' => 'Outward', 'handling_person' => 'Komal Rathod',
                    'scheme' => 'GOGTP-2024', 'bank_name' => 'HDFC Bank Ltd.', 'bank_branch' => 'Surat Branch',
                    'loan_amount' => 29500000, 'project_cost_lakhs' => 38264000, 'loan_sanction_date' => '2025-06-17',
                    'product' => 'GOGTP-24 (Interest+Capital+PT) + Electric Duty',
                    'account_no' => '801715883', 'first_disbursement_date' => '2025-06-28',
                    'registered_email' => 'anjalitex0085@outlook.com', 'portal_username' => 'anjalitex0085@outlook.com',
                    'application_no' => 'Offline', 'government_office' => 'Surat DIC',
                    'current_stage' => 'AO', 'next_stage_target' => 'ADVANCE CLAIM', 'target_date' => '2026-06-30',
                ],
            ];

            foreach ($sampleFiles as $row) {
                $handler = ExcelDataImporter::resolveHandler($row['handling_person'] ?? null);

                $firm = Firm::firstOrCreate(
                    ['name' => $row['firm_name']],
                    [
                        'status' => 'Converted',
                        'marketing_person_id' => $handler?->id,
                        'owner_name' => $row['owner_name'] ?? null,
                        'owner_phone' => $row['owner_phone'] ?? null,
                        'contact_person' => $row['owner_name'] ?? null,
                        'contact_phone' => $row['owner_phone'] ?? null,
                    ]
                );

                SubsidyFile::create([
                    'sr_no' => $row['sr_no'],
                    'file_no' => $row['file_no'],
                    'priority_type' => $row['priority_type'],
                    'inward_date' => $row['inward_date'],
                    'firm_id' => $firm->id,
                    'handling_person_id' => $handler?->id,
                    'handling_person_name' => $handler?->name,
                    'main_stage' => $row['main_stage'],
                    'sub_stage' => $row['sub_stage'],
                    'current_stage' => $row['current_stage'] ?? null,
                    'next_stage_target' => $row['next_stage_target'] ?? null,
                    'target_date' => $row['target_date'] ?? null,
                    'scheme' => $row['scheme'],
                    'product' => $row['product'] ?? null,
                    'bank_name' => $row['bank_name'] ?? null,
                    'bank_branch' => $row['bank_branch'] ?? null,
                    'loan_amount' => $row['loan_amount'] ?? null,
                    'project_cost_lakhs' => $row['project_cost_lakhs'] ?? null,
                    'loan_sanction_date' => $row['loan_sanction_date'] ?? null,
                    'account_no' => $row['account_no'] ?? null,
                    'first_disbursement_date' => $row['first_disbursement_date'] ?? null,
                    'registered_email' => $row['registered_email'] ?? null,
                    'portal_username' => $row['portal_username'] ?? null,
                    'application_no' => $row['application_no'] ?? null,
                    'government_office' => $row['government_office'] ?? null,
                    'fee_rate' => $row['fee_rate'] ?? null,
                ]);
            }
        }
    }
}
