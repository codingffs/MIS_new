<?php

namespace App\Filament\Widgets;

use App\Models\SubsidyFile;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class SubStageBreakdownChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Files by Sub-Stage';

    protected function getData(): array
    {
        $rows = SubsidyFile::query()
            ->select(DB::raw("COALESCE(sub_stage, 'Unspecified') as stage_name"), DB::raw('COUNT(*) as total'))
            ->groupBy('stage_name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Files',
                    'data' => $rows->pluck('total')->all(),
                    'backgroundColor' => [
                        '#10b981', '#f59e0b', '#ef4444', '#6366f1',
                        '#3b82f6', '#8b5cf6', '#ec4899', '#14b8a6',
                    ],
                ],
            ],
            'labels' => $rows->pluck('stage_name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
