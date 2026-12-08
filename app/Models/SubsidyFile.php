<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubsidyFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'sr_no',
        'file_no',
        'priority_type',
        'source_reference',
        'inward_date',
        'inward_date_raw',
        'firm_id',
        'handling_person_id',
        'handling_person_name',
        'main_stage',
        'sub_stage',
        'current_stage',
        'next_stage_target',
        'target_date',
        'target_date_raw',
        'scheme',
        'product',
        'bank_name',
        'bank_branch',
        'loan_amount',
        'loan_amount_raw',
        'project_cost_lakhs',
        'loan_sanction_date',
        'loan_sanction_date_raw',
        'account_no',
        'first_disbursement_date',
        'first_disbursement_date_raw',
        'registered_email',
        'email_password',
        'portal_username',
        'portal_password',
        'application_no',
        'government_office',
        'fee_rate',
        'remark',
        'kanban_order',
    ];

    protected $casts = [
        'inward_date' => 'date',
        'target_date' => 'date',
        'loan_sanction_date' => 'date',
        'first_disbursement_date' => 'date',
        'loan_amount' => 'decimal:2',
        'project_cost_lakhs' => 'decimal:2',
        'email_password' => 'encrypted',
        'portal_password' => 'encrypted',
    ];

    protected static function booted(): void
    {
        static::saving(function (SubsidyFile $file) {
            if ($file->sr_no === null) {
                $file->sr_no = static::nextSrNo();
            }
            if (blank($file->file_no)) {
                $file->file_no = static::nextFileNo((int) $file->sr_no);
            }
            if ($file->handling_person_id) {
                $file->handling_person_name = User::find($file->handling_person_id)?->name;
            }
        });

        static::saved(function (SubsidyFile $file) {
            // Keep Client Marketing Person in sync with SubsidyFile Handling Person
            if ($file->wasChanged('handling_person_id') && $file->handling_person_id && $file->firm_id) {
                Firm::where('id', $file->firm_id)
                    ->where(function ($q) use ($file) {
                        $q->whereNull('marketing_person_id')
                            ->orWhere('marketing_person_id', '!=', $file->handling_person_id);
                    })
                    ->update(['marketing_person_id' => $file->handling_person_id]);
            }
        });
    }

    public static function nextSrNo(): int
    {
        return ((int) static::max('sr_no')) + 1;
    }

    public static function nextFileNo(?int $srNo = null): string
    {
        $num = $srNo ?? static::nextSrNo();

        return str_pad((string) $num, 3, '0', STR_PAD_LEFT) . '/' . now()->year;
    }

    public function firm(): BelongsTo
    {
        return $this->belongsTo(Firm::class);
    }

    public function handlingPerson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handling_person_id');
    }

    public function electricDutyApplications(): HasMany
    {
        return $this->hasMany(ElectricDutyApplication::class);
    }

    public function subsidyClaims(): HasMany
    {
        return $this->hasMany(SubsidyClaim::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(FileAlert::class);
    }
}
