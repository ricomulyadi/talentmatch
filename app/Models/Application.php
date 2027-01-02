<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    protected $fillable = [
        'job_posting_id', 'user_id', 'cover_letter',
        'resume_path', 'status', 'match_score',
    ];

    public function jobPosting()
    {
        return $this->belongsTo(JobPosting::class);
    }

    public function talent()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}