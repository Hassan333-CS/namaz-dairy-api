<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NamazDiary extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'diary_date',
        'fajr',
        'dhuhr',
        'asr',
        'maghrib',
        'isha',
        'notes',
    ];

    protected $casts = [
        'diary_date' => 'date:Y-m-d',
        'fajr'       => 'boolean',
        'dhuhr'      => 'boolean',
        'asr'        => 'boolean',
        'maghrib'    => 'boolean',
        'isha'       => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Count how many prayers were offered
    public function getPrayersOfferedAttribute(): int
    {
        return collect(['fajr', 'dhuhr', 'asr', 'maghrib', 'isha'])
            ->filter(fn($p) => $this->$p)
            ->count();
    }
}
