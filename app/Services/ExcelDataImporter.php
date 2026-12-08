<?php

namespace App\Services;

use App\Models\ElectricDutyApplication;
use App\Models\FileAlert;
use App\Models\Firm;
use App\Models\SubsidyClaim;
use App\Models\SubsidyFile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ExcelDataImporter
{
    public static function parseDate(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        $value = trim($value);
        if ($value === '' || in_array(strtoupper($value), ['N.A', 'N.A.', 'DONE', 'SELF FINANCE'], true)) {
            return null;
        }

        // Handle multi-line dates by taking the first line
        $firstLine = trim(explode("\n", str_replace("\r", '', $value))[0]);

        // Excel serial date (5 digits like 44597)
        if (is_numeric($firstLine) && (int) $firstLine > 30000 && (int) $firstLine < 60000) {
            return Carbon::createFromDate(1899, 12, 30)->addDays((int) $firstLine);
        }

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'd.m.Y', 'd-m-y', 'd/m/y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $firstLine);
                if ($parsed && $parsed->year >= 1990 && $parsed->year <= 2040) {
                    return $parsed->startOfDay();
                }
            } catch (\Throwable) {
                // Continue trying formats
            }
        }

        return null;
    }

    public static function parseAmount(?string $value): ?float
    {
        if (! $value) {
            return null;
        }

        $clean = trim($value);
        if ($clean === '' || stripos($clean, 'self') !== false) {
            return null;
        }

        // If multiple amounts separated by &, sum them
        if (str_contains($clean, '&')) {
            $sum = 0.0;
            $found = false;
            foreach (explode('&', $clean) as $part) {
                $num = self::parseSingleAmount($part);
                if ($num !== null) {
                    $sum += $num;
                    $found = true;
                }
            }
            return $found ? $sum : null;
        }

        return self::parseSingleAmount($clean);
    }

    protected static function parseSingleAmount(string $value): ?float
    {
        $stripped = preg_replace('/[^0-9.]/', '', $value);
        if ($stripped === '' || $stripped === '.') {
            return null;
        }

        return (float) $stripped;
    }

    public static function resolveHandler(?string $name): ?User
    {
        if (! $name || trim($name) === '') {
            return null;
        }

        $cleanName = trim($name);
        // Normalize minor spelling variants from the sheet
        if (strcasecmp($cleanName, 'Harshita Shukhla') === 0) {
            $cleanName = 'Harshita Shukla';
        }

        $email = Str::slug($cleanName, '.') . '@subsidymis.local';

        return User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $cleanName,
                'password' => Hash::make('password'),
                'role' => 'handler',
            ]
        );
    }

    public static function generateAlertsForFile(SubsidyFile $file): void
    {
        $subStage = strtolower((string) $file->sub_stage);

        if (str_contains($subStage, 'query')) {
            FileAlert::firstOrCreate(
                ['subsidy_file_id' => $file->id, 'alert_type' => 'query_pending', 'is_resolved' => false],
                [
                    'title' => "Query Pending: {$file->firm?->name}",
                    'message' => "File {$file->file_no} ({$file->scheme}) has an open query ({$file->sub_stage}).",
                    'severity' => 'danger',
                    'due_date' => $file->target_date,
                ]
            );
        }

        if (str_contains($subStage, '5 year') || str_contains(strtolower((string) $file->main_stage), '5 year')) {
            FileAlert::firstOrCreate(
                ['subsidy_file_id' => $file->id, 'alert_type' => 'five_year_complete', 'is_resolved' => false],
                [
                    'title' => "5-Year Period Complete: {$file->firm?->name}",
                    'message' => "File {$file->file_no} has reached 5-year completion ({$file->sub_stage}). Review final claim.",
                    'severity' => 'info',
                    'due_date' => $file->target_date,
                ]
            );
        }

        if ($file->target_date) {
            if ($file->target_date->isPast()) {
                FileAlert::firstOrCreate(
                    ['subsidy_file_id' => $file->id, 'alert_type' => 'overdue', 'is_resolved' => false],
                    [
                        'title' => "Overdue Target: {$file->firm?->name}",
                        'message' => "Target date {$file->target_date->format('d-m-Y')} has passed for {$file->file_no}.",
                        'severity' => 'danger',
                        'due_date' => $file->target_date,
                    ]
                );
            } elseif ($file->target_date->diffInDays(now()) <= 30) {
                FileAlert::firstOrCreate(
                    ['subsidy_file_id' => $file->id, 'alert_type' => 'target_due', 'is_resolved' => false],
                    [
                        'title' => "Upcoming Target: {$file->firm?->name}",
                        'message' => "Target date {$file->target_date->format('d-m-Y')} is within 30 days for {$file->file_no}.",
                        'severity' => 'warning',
                        'due_date' => $file->target_date,
                    ]
                );
            }
        }
    }
}
