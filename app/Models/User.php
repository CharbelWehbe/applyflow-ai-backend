<?php


namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Carbon;

use App\Models\Profile;
use App\Models\Generation;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Mass assignable fields
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'plan',
        'plan_expires_at',
        'role',
    ];

    /**
     * Hidden fields
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casts
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'plan_expires_at' => 'datetime',
        ];
    }

    // RELATIONS

    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    public function Generations()
    {
        return $this->hasMany(Generation::class);
    }

public function hasActivePro(): bool
{
    return $this->plan === 'pro'
        && $this->plan_expires_at
        && $this->plan_expires_at->isFuture();
}


public function refreshPlanStatus(): void
{
    if (
        $this->plan === 'pro' &&
        $this->plan_expires_at &&
        Carbon::parse($this->plan_expires_at)->isPast()
    ) {
        $this->update([
            'plan' => 'free',
            'plan_expires_at' => null,
        ]);
    }
}
}