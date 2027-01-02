<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $fillable = [
        'user_id', 'name', 'industry', 'location', 'website', 'logo', 'description',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function jobPostings()
    {
        return $this->hasMany(JobPosting::class);
    }
}