<?php

namespace App\Console\Commands;

use App\Models\SubsidyFile;
use App\Services\ExcelDataImporter;
use Illuminate\Console\Command;

class CheckMisAlerts extends Command
{
    protected $signature = 'mis:check-alerts';

    protected $description = 'Scan all subsidy files for overdue targets, upcoming deadlines, open queries, and 5-year completions';

    public function handle(): int
    {
        $count = 0;
        SubsidyFile::with('firm')->chunk(100, function ($files) use (&$count) {
            foreach ($files as $file) {
                ExcelDataImporter::generateAlertsForFile($file);
                $count++;
            }
        });

        $this->info("Scanned {$count} subsidy files and updated alerts.");

        return self::SUCCESS;
    }
}
