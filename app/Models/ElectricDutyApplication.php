<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectricDutyApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'sr_no',
        'subsidy_file_id',
        'firm_name',
        'status',
        'application_no',
        'submission_date',
        'portal_username',
        'portal_password',
        'application_type',
        'connection_type',
        'fee_amount',
        'query_raise_date',
        'query_note',
        'process_by',
        'outward_by',
        'file_given',
        'file_received',
    ];

    protected $casts = [
        'submission_date' => 'date',
        'query_raise_date' => 'date',
        'fee_amount' => 'decimal:2',
        'portal_password' => 'encrypted',
    ];

    public function subsidyFile(): BelongsTo
    {
        return $this->belongsTo(SubsidyFile::class);
    }
}
