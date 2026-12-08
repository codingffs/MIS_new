<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DropdownOption extends Model
{
    protected $fillable = [
        'category',
        'label',
    ];

    public static function forCategory(string $category): array
    {
        return static::query()
            ->where('category', $category)
            ->orderBy('label')
            ->pluck('label', 'label')
            ->all();
    }

    public static function addOption(string $category, string $label): string
    {
        $clean = trim($label);
        static::firstOrCreate([
            'category' => $category,
            'label' => $clean,
        ]);

        return $clean;
    }
}
