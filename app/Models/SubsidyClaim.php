<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubsidyClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'sr_no',
        'subsidy_file_id',
        'firm_name',
        'loan_amount',
        'subsidy_amount',
        'fees_amount',
        'expenses_amount',
        'other_inspector',
        'grant_charge',
        'action_1',
        'action_1_date',
        'action_1_raw',
        'action_2',
        'action_2_date',
        'action_2_raw',
        'action_3',
        'action_3_date',
        'action_3_raw',
        'action_4',
        'action_4_date',
        'action_4_raw',
    ];

    protected $casts = [
        'loan_amount' => 'decimal:2',
        'subsidy_amount' => 'decimal:2',
        'fees_amount' => 'decimal:2',
        'expenses_amount' => 'decimal:2',
        'grant_charge' => 'decimal:2',
        'action_1_date' => 'date',
        'action_2_date' => 'date',
        'action_3_date' => 'date',
        'action_4_date' => 'date',
    ];

    public function subsidyFile(): BelongsTo
    {
        return $this->belongsTo(SubsidyFile::class);
    }
}
