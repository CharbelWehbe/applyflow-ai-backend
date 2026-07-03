<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Auth\Notifications\ResetPassword;

class AppServiceProvider extends ServiceProvider
{
public function boot(): void
{
    // Schema::defaultStringLength(191);

    ResetPassword::createUrlUsing(function ($user, string $token) {
        return env('FRONTEND_URL') . '/reset-password?token=' . $token . '&email=' . urlencode($user->email);
    });
}

    public function register(): void
    {
        //
    }
}