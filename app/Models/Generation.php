<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Generation  extends Model
{
    protected $fillable = [
        'user_id',
        'job_description',
        'generated_text',
        'mode'
    ];

        protected $casts = [
        'generated_text' => 'array',
    ];
}