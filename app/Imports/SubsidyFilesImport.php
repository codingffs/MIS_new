<?php

namespace App\Imports;

use App\Models\DropdownOption;
use App\Models\Firm;
use App\Models\SubsidyFile;
use App\Models\User;
use App\Services\ExcelDataImporter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SubsidyFilesImport implements ToCollection
{
    public int $createdCount = 0;

    public int $updatedCount = 0;

    public int $skippedCount = 0;

    /** @var array<string, bool> */
    protected array $dropdownCache = [];

    /** @var array<string, ?User> */
    protected array $userCache = [];

    /** @var array<string, Firm> */
    protected array $firmCache = [];

    protected int $nextSrNo = 0;

    public function importFile(string $fullPath): void
    {
        $reader = IOFactory::createReaderForFile($fullPath);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }

        $spreadsheet = $reader->load($fullPath);
        $sheetTitles = array_map(fn ($s) => $s->getTitle(), $spreadsheet->getAllSheets());

        DB::transaction(function () use ($spreadsheet, $sheetTitles): void {
            $this->warmCaches();

            foreach ($spreadsheet->getAllSheets() as $sheet) {
                $title = $sheet->getTitle();
                if (stripos($title, 'copy of ') === 0) {
                    $original = substr($title, 8);
                    if (in_array($original, $sheetTitles, true)) {
                        continue;
                    }
                }

                $rows = collect($sheet->toArray(null, true, false, false))
                    ->map(fn (array $row) => collect($row));

                $this->processSheetRows($rows);
            }
        });
    }

    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($rows): void {
            $this->warmCaches();
            $this->processSheetRows($rows);
        });
    }

    protected function warmCaches(): void
    {
        if ($this->dropdownCache === []) {
            foreach (DropdownOption::all(['category', 'label']) as $opt) {
                $this->dropdownCache[$opt->category . '|' . strtolower($opt->label)] = true;
            }
        }

        if ($this->firmCache === []) {
            foreach (Firm::all() as $firm) {
                $this->firmCache[strtolower(trim($firm->name))] = $firm;
            }
        }

        if ($this->nextSrNo === 0) {
            $this->nextSrNo = SubsidyFile::nextSrNo();
        }
    }

    protected function addCachedOption(string $type, ?string $value): void
    {
        $value = $value !== null ? trim($value) : '';
        if ($value === '') {
            return;
        }
        $key = $type . '|' . strtolower($value);
        if (isset($this->dropdownCache[$key])) {
            return;
        }
        DropdownOption::addOption($type, $value);
        $this->dropdownCache[$key] = true;
    }

    protected function resolveCachedHandler(?string $name): ?User
    {
        $key = strtolower(trim((string) $name));
        if ($key === '') {
            return null;
        }
        if (! array_key_exists($key, $this->userCache)) {
            $this->userCache[$key] = ExcelDataImporter::resolveHandler($name);
        }

        return $this->userCache[$key];
    }

    protected function processSheetRows(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        // Find the header row (handles sheets with extra top rows like "litchi,2,3,4...")
        $headerIndex = null;
        $headers = [];

        foreach ($rows as $idx => $row) {
            $cells = $row->map(fn ($v) => trim((string) $v))->all();
            $normalized = array_map(fn ($c) => strtolower(preg_replace('/\s+/', ' ', $c)), $cells);

            if (in_array('firm name', $normalized, true) && (in_array('sr no.', $normalized, true) || in_array('file no.', $normalized, true))) {
                $headerIndex = $idx;
                $headers = $normalized;
                break;
            }
        }

        if ($headerIndex === null) {
            return;
        }

        // Build column index map (handles duplicate column names like Stage, Contact No., Target Date)
        $colMap = [];
        foreach ($headers as $i => $name) {
            if ($name === '') {
                continue;
            }
            if (! isset($colMap[$name])) {
                $colMap[$name] = [$i];
            } else {
                $colMap[$name][] = $i;
            }
        }

        $get = function (array $row, string $key, int $occurrence = 0) use ($colMap): ?string {
            if (! isset($colMap[$key][$occurrence])) {
                return null;
            }
            $val = $row[$colMap[$key][$occurrence]] ?? null;
            if ($val === null) {
                return null;
            }
            $str = trim((string) $val);

            return $str === '' ? null : $str;
        };

        foreach ($rows->slice($headerIndex + 1) as $rowObj) {
            $row = $rowObj->all();
            $firmName = $get($row, 'firm name');
            if (! $firmName) {
                $this->skippedCount++;
                continue;
            }

            $srNoRaw = $get($row, 'sr no.');
            $srNo = is_numeric($srNoRaw) ? (int) $srNoRaw : null;
            $fileNo = $get($row, 'file no.');

            // Priority & Inward Date handling
            $inwardRaw = $get($row, 'inward date');
            $inwardDate = ExcelDataImporter::parseDate($inwardRaw);
            $sourceRef = null;
            if ($inwardRaw && ! $inwardDate && ! in_array(strtolower($inwardRaw), ['regular', 'offline-urgent', 'direct follow-up', 'direct follow up', 'direct follw'], true)) {
                $sourceRef = $inwardRaw;
            }

            $priorityType = 'Regular';
            foreach ([$fileNo, $inwardRaw] as $candidate) {
                if (! $candidate) {
                    continue;
                }
                if (stripos($candidate, 'urgent') !== false) {
                    $priorityType = 'Offline-Urgent';
                } elseif (stripos($candidate, 'direct') !== false) {
                    $priorityType = 'Direct follow-up';
                }
            }

            // Stage columns (Sheet 1 has Main Stage + Sub-Stage; Sheet 2 has Stage (detail) + Stage (main))
            $mainStage = $get($row, 'main stage') ?? $get($row, 'stage', 1) ?? 'Application';
            $subStage = $get($row, 'sub-stage') ?? $get($row, 'stage', 0) ?? 'Paper Pending';

            $handlerName = $get($row, 'handling person');
            $handler = $this->resolveCachedHandler($handlerName);

            $scheme = $get($row, 'scheme');
            $bankName = $get($row, 'bank');
            $bankBranch = $get($row, 'branch');
            $loanRaw = $get($row, 'loan amount');
            $loanAmount = ExcelDataImporter::parseAmount($loanRaw);
            $sanctionRaw = $get($row, 'loan sanction date');
            $sanctionDate = ExcelDataImporter::parseDate($sanctionRaw);
            $product = $get($row, 'product');
            $accountNo = $get($row, 'account no.');
            $disbRaw = $get($row, '1st dis. date');
            $disbDate = ExcelDataImporter::parseDate($disbRaw);

            // Owner / Contact details
            $ownerName = $get($row, 'owner name') ?? $get($row, 'owner name/cont person');
            $contactPerson = $get($row, 'contact person') ?? $ownerName;
            $ownerPhone = $get($row, 'contact no.', 1) ?? $get($row, 'contact no.', 0);
            $contactPhone = $get($row, 'contact no.', 0) ?? $ownerPhone;
            $recoveryPhone = $get($row, 'recovery phone no.');
            $recoveryEmail = $get($row, 'recovery mail id');

            $regEmail = $get($row, 'registered mail id');
            $mailPass = $get($row, 'mail id password');
            $portalUser = $get($row, 'portal user name');
            $portalPass = $get($row, 'portal password');
            $appNo = $get($row, 'application no.');
            $govtOffice = $get($row, 'government office');
            $remark = $get($row, 'remark');
            $rate = $get($row, 'rate');
            $currentStage = $get($row, 'current stage');
            $nextTarget = $get($row, 'next stage target');
            $targetRaw = $get($row, 'target date');
            $targetDate = ExcelDataImporter::parseDate($targetRaw);
            $projectCostRaw = $get($row, 'project cost');
            $projectCost = ExcelDataImporter::parseAmount($projectCostRaw);

            // Register new dropdown options automatically
            $this->addCachedOption('main_stage', $mainStage);
            $this->addCachedOption('sub_stage', $subStage);
            $this->addCachedOption('scheme', $scheme);
            $this->addCachedOption('bank', $bankName);
            $this->addCachedOption('government_office', $govtOffice);

            // Find or create Firm (cached)
            $firmKey = strtolower(trim($firmName));
            if (isset($this->firmCache[$firmKey])) {
                $firm = $this->firmCache[$firmKey];
            } else {
                $firm = Firm::create([
                    'name' => $firmName,
                    'status' => 'Converted',
                    'project_cost' => $projectCost,
                    'ref_name' => $sourceRef,
                    'marketing_person_id' => $handler?->id,
                    'owner_name' => $ownerName,
                    'owner_phone' => $ownerPhone,
                    'contact_person' => $contactPerson,
                    'contact_phone' => $contactPhone,
                    'recovery_phone' => $recoveryPhone,
                    'recovery_email' => $recoveryEmail,
                ]);
                $this->firmCache[$firmKey] = $firm;
            }

            // Update missing firm fields if newly provided
            $firmUpdates = [];
            if (! $firm->owner_name && $ownerName) {
                $firmUpdates['owner_name'] = $ownerName;
            }
            if (! $firm->owner_phone && $ownerPhone) {
                $firmUpdates['owner_phone'] = $ownerPhone;
            }
            if (! $firm->marketing_person_id && $handler) {
                $firmUpdates['marketing_person_id'] = $handler->id;
            }
            if (! $firm->project_cost && $projectCost) {
                $firmUpdates['project_cost'] = $projectCost;
            }
            if ($firmUpdates !== []) {
                $firm->update($firmUpdates);
            }

            $match = ['firm_id' => $firm->id];
            if ($fileNo) {
                $match['file_no'] = $fileNo;
            } elseif ($srNo) {
                $match['sr_no'] = $srNo;
            }
            if ($scheme) {
                $match['scheme'] = $scheme;
            }

            $existing = SubsidyFile::where($match)->first();
            $resolvedSrNo = $srNo ?? ($existing?->sr_no ?? $this->nextSrNo++);
            $payload = [
                'sr_no' => $resolvedSrNo,
                'file_no' => $fileNo ?? ($existing?->file_no ?? SubsidyFile::nextFileNo($resolvedSrNo)),
                'priority_type' => $priorityType,
                'source_reference' => $sourceRef ?? $existing?->source_reference,
                'inward_date' => $inwardDate ?? $existing?->inward_date,
                'inward_date_raw' => $inwardRaw ?? $existing?->inward_date_raw,
                'firm_id' => $firm->id,
                'handling_person_id' => $handler?->id ?? $existing?->handling_person_id,
                'handling_person_name' => $handler?->name ?? $existing?->handling_person_name,
                'main_stage' => $mainStage,
                'sub_stage' => $subStage,
                'current_stage' => $currentStage ?? $existing?->current_stage,
                'next_stage_target' => $nextTarget ?? $existing?->next_stage_target,
                'target_date' => $targetDate ?? $existing?->target_date,
                'target_date_raw' => $targetRaw ?? $existing?->target_date_raw,
                'scheme' => $scheme ?? $existing?->scheme,
                'product' => $product ?? $existing?->product,
                'bank_name' => $bankName ?? $existing?->bank_name,
                'bank_branch' => $bankBranch ?? $existing?->bank_branch,
                'loan_amount' => $loanAmount ?? $existing?->loan_amount,
                'loan_amount_raw' => $loanRaw ?? $existing?->loan_amount_raw,
                'project_cost_lakhs' => $projectCost ?? $existing?->project_cost_lakhs,
                'loan_sanction_date' => $sanctionDate ?? $existing?->loan_sanction_date,
                'loan_sanction_date_raw' => $sanctionRaw ?? $existing?->loan_sanction_date_raw,
                'account_no' => $accountNo ?? $existing?->account_no,
                'first_disbursement_date' => $disbDate ?? $existing?->first_disbursement_date,
                'first_disbursement_date_raw' => $disbRaw ?? $existing?->first_disbursement_date_raw,
                'registered_email' => $regEmail ?? $existing?->registered_email,
                'email_password' => $mailPass ?? $existing?->email_password,
                'portal_username' => $portalUser ?? $existing?->portal_username,
                'portal_password' => $portalPass ?? $existing?->portal_password,
                'application_no' => $appNo ?? $existing?->application_no,
                'government_office' => $govtOffice ?? $existing?->government_office,
                'fee_rate' => $rate ?? $existing?->fee_rate,
                'remark' => $remark ?? $existing?->remark,
            ];

            if ($existing) {
                $existing->update($payload);
                $this->updatedCount++;
            } else {
                SubsidyFile::create($payload);
                $this->createdCount++;
            }
        }
    }
}
