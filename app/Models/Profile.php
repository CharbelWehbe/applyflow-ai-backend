<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'bio',
        'years_experience',
        'hourly_rate',
        'tone',
        'portfolio_links'
    ];

    protected $casts = [
        'portfolio_links' => 'array'
    ];
}
