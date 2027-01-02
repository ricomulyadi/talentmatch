<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Skill extends Model
{
    protected $fillable = ['name'];

    public function talentProfiles(): BelongsToMany
    {
        return $this->belongsToMany(TalentProfile::class, 'talent_skill')
            ->withPivot('level');
    }

    public function jobPostings(): BelongsToMany
    {
        return $this->belongsToMany(JobPosting::class, 'job_skill');
    }
}
