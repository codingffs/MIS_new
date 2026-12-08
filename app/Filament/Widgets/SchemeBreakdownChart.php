<?php

namespace App\Filament\Widgets;

use App\Models\SubsidyFile;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class SchemeBreakdownChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Files by Scheme';

    protected function getData(): array
    {
        $rows = SubsidyFile::query()
            ->select(DB::raw("COALESCE(scheme, 'Unspecified') as scheme_name"), DB::raw('COUNT(*) as total'))
            ->groupBy('scheme_name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Files',
                    'data' => $rows->pluck('total')->all(),
                    'backgroundColor' => [
                        '#6366f1', '#10b981', '#f59e0b', '#ef4444',
                        '#3b82f6', '#8b5cf6', '#ec4899', '#14b8a6',
                    ],
                ],
            ],
            'labels' => $rows->pluck('scheme_name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
