<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BeautyProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'skin_type',
        'skin_tone',
        'undertone',
        'skin_concerns',
        'budget',
        'makeup_preference',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'skin_concerns' => 'array',
        ];
    }

    /**
     * Get the user that owns the beauty profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
