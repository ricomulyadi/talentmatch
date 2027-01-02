<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobPosting extends Model
{
    protected $fillable = [
    'company_id',
    'title',
    'description',
    'requirements',
    'location',
    'job_type',
    'work_mode',
    'salary_min',
    'salary_max',
    'status',
    'deadline',
    'min_experience_years',
    'custom_skills',
];

protected function casts(): array
{
    return [
        'deadline' => 'date',
        'salary_min' => 'integer',
        'salary_max' => 'integer',
        'min_experience_years' => 'integer',
        'custom_skills' => 'array',
    ];
}
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function skills()
    {
        return $this->belongsToMany(Skill::class, 'job_skill');
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }
}