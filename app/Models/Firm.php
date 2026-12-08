<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Firm extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'status',
        'project_cost',
        'ref_name',
        'marketing_person_id',
        'owner_name',
        'owner_phone',
        'contact_person',
        'contact_phone',
        'recovery_phone',
        'recovery_email',
        'pan_number',
        'notes',
    ];

    protected $casts = [
        'project_cost' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saved(function (Firm $firm) {
            // Keep SubsidyFile Handling Person in sync with Client Marketing Person
            if ($firm->wasChanged('marketing_person_id') && $firm->marketing_person_id) {
                $user = User::find($firm->marketing_person_id);
                if ($user) {
                    $firm->subsidyFiles()->update([
                        'handling_person_id' => $user->id,
                        'handling_person_name' => $user->name,
                    ]);
                }
            }
        });
    }

    public function marketingPerson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketing_person_id');
    }

    public function subsidyFiles(): HasMany
    {
        return $this->hasMany(SubsidyFile::class);
    }
}
