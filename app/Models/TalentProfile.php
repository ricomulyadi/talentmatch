<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TalentProfile extends Model
{
    protected $fillable = [
        'user_id',
        'headline',
        'bio',
        'location',
        'experience_years',
        'portfolio_url',
        'resume_path',
        'expected_salary',
        'education',
        'university',
        'current_position',
        'interests',
        'career_goals',
        'work_preferences',
    ];
    
    protected function casts(): array
    {
        return [
            'interests' => 'array',
            'work_preferences' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'talent_skill')
            ->withPivot('level');
    }
}
