<?php

namespace App\Filament\Widgets;

use App\Models\Firm;
use App\Models\SubsidyFile;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MisStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $activeLeads = Firm::whereIn('status', ['New', 'Follow-Up', 'Interested'])->count();
        $convertedClients = Firm::where('status', 'Converted')->count();
        $totalFiles = SubsidyFile::count();
        $totalLoanCr = SubsidyFile::sum('loan_amount') / 10000000;

        return [
            Stat::make('Pipeline Leads', number_format($activeLeads))
                ->description('New, Follow-Up & Interested')
                ->descriptionIcon('heroicon-m-user-plus')
                ->color('info'),

            Stat::make('Active Clients', number_format($convertedClients))
                ->description('Converted firms')
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('primary'),

            Stat::make('Subsidy Files', number_format($totalFiles))
                ->description('Across all schemes & DIC offices')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('success'),

            Stat::make('Loan Portfolio', '₹ ' . number_format($totalLoanCr, 2) . ' Cr')
                ->description('Sanctioned loan value tracked')
                ->descriptionIcon('heroicon-m-building-library')
                ->color('warning'),
        ];
    }
}
