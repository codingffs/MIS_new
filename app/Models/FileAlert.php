<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FileAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'subsidy_file_id',
        'title',
        'message',
        'alert_type',
        'severity',
        'due_date',
        'is_resolved',
        'resolved_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'is_resolved' => 'boolean',
        'resolved_at' => 'datetime',
    ];

    public function subsidyFile(): BelongsTo
    {
        return $this->belongsTo(SubsidyFile::class);
    }
}
