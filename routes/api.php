<?php

// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Route;
// use Illuminate\Foundation\Auth\EmailVerificationRequest;
// use App\Events\UserVerified;
// use App\Http\Controllers\GenerationController;
// use App\Http\Controllers\ProfileController;
// use App\Http\Controllers\TemplateController;
// use App\Http\Controllers\AuthController;
// use App\Models\User;
// use Illuminate\Auth\Events\Verified;
// use App\Http\Controllers\Admin\UserPlanController;
// use Illuminate\Support\Facades\Password;
// use Illuminate\Support\Facades\Hash;
// use Illuminate\Auth\Events\PasswordReset;
// use Illuminate\Support\Str;


// Route::get('/health', function () {
//     return response()->json(['status' => 'ok']);
// });


// Route::get('/test-mail', function () {
//     try {
//         \Illuminate\Support\Facades\Mail::raw('Test email from ApplyFlow AI', function ($message) {
//             $message->to('wehbecharbel45@gmail.com')
//                     ->subject('Test Email');
//         });
//         return response()->json(['status' => 'Mail sent successfully']);
//     } catch (\Exception $e) {
//         return response()->json(['error' => $e->getMessage()], 500);
//     }
// });

// // Forgot password — send reset link
// Route::post('/forgot-password', function (Request $request) {
//     $request->validate(['email' => 'required|email']);

//     $status = Password::sendResetLink($request->only('email'));

//     return $status === Password::RESET_LINK_SENT
//         ? response()->json(['message' => 'Reset link sent to your email.'])
//         : response()->json(['message' => 'Email not found.'], 404);
// })->middleware('throttle:5,1')->name('password.email');

// // Reset password — submit new password
// Route::post('/reset-password', function (Request $request) {
//     $request->validate([
//         'token'    => 'required',
//         'email'    => 'required|email',
//         'password' => 'required|min:8|confirmed',
//     ]);

//     $status = Password::reset(
//         $request->only('email', 'password', 'password_confirmation', 'token'),
//         function (User $user, string $password) {
//             $user->forceFill([
//                 'password'       => Hash::make($password),
//                 'remember_token' => Str::random(60),
//             ])->save();

//             event(new PasswordReset($user));
//         }
//     );

//     return $status === Password::PASSWORD_RESET
//         ? response()->json(['message' => 'Password reset successfully.'])
//         : response()->json(['message' => 'Invalid or expired token.'], 400);
// })->name('password.reset');


// /*
// |--------------------------------------------------------------------------
// | PUBLIC ROUTES
// |--------------------------------------------------------------------------
// */

// Route::post('/register', [AuthController::class, 'register']);

// Route::post('/login', [AuthController::class, 'login'])
//     ->middleware('throttle:5,1');

// /*
// |--------------------------------------------------------------------------
// | EMAIL VERIFICATION
// |--------------------------------------------------------------------------
// */

// // Verify Email

// Route::get('/email/verify/{id}/{hash}', function (
//     Request $request,
//     $id,
//     $hash
// ) {
//     $user = User::findOrFail($id);

//     if (!hash_equals(
//         (string) $hash,
//         sha1($user->getEmailForVerification())
//     )) {
//         return redirect(env('FRONTEND_URL') . '/email-error');
//     }

//     if (!$user->hasVerifiedEmail()) {
//         $user->markEmailAsVerified();
//     }

//     // ✅ Redirect to frontend success page
//     return redirect(env('FRONTEND_URL') . '/email-verified');
// })->middleware(['signed'])->name('verification.verify');


// // Resend Verification Email
// Route::post('/email/verification-notification', function (Request $request) {

//     $request->user()->sendEmailVerificationNotification();

//     return response()->json([
//         'message' => 'Verification link sent'
//     ]);
// })->middleware(['auth:sanctum', 'throttle:6,1']);



// /*
// |--------------------------------------------------------------------------
// | PROTECTED ROUTES
// |--------------------------------------------------------------------------
// */

// Route::middleware(['auth:sanctum', 'verified', 'check.expiry'])->group(function () {
// Route::middleware(['auth:sanctum', 'verified'])->group(function () {

//     // AUTH
//     Route::get('/me', [AuthController::class, 'me']);
//     Route::post('/logout', [AuthController::class, 'logout']);


//     // Available to ALL users
//     Route::post('/generate-content', [GenerationController::class, 'generate']);


//     Route::middleware('pro')->group(function () {
//         Route::get('/content',          [GenerationController::class, 'history']);
//         Route::get('/profile',            [ProfileController::class, 'show']);
//         Route::post('/profile',           [ProfileController::class, 'update']);
//         Route::get('/templates',          [TemplateController::class, 'index']);
//         Route::post('/templates',         [TemplateController::class, 'store']);
//         Route::delete('/templates/{id}',  [TemplateController::class, 'destroy']);
//     });

//         Route::middleware('admin')->prefix('admin')->group(function () {
//         Route::post('/users/{id}/upgrade', [UserPlanController::class, 'upgradeToPro']);
//         Route::post('/users/{id}/extend', [UserPlanController::class, 'extendPro']);
//         Route::post('/users/{id}/downgrade', [UserPlanController::class, 'downgrade']);
//     });
// });
// });





















use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\GenerationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\AuthController;
use App\Models\User;
use App\Http\Controllers\Admin\UserPlanController;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;

// ── PUBLIC ──

// Handle preflight OPTIONS requests
Route::options('{any}', function () {
    return response()->json([], 200);
})->where('any', '.*');


Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});



Route::get('/test-mail', function () {
    try {
        \Illuminate\Support\Facades\Mail::raw('Test email from ApplyFlow AI', function ($message) {
            $message->to('wehbecharbel45@gmail.com')
                    ->subject('Test Email from Brevo');
        });
        return response()->json([
            'status' => 'Mail sent successfully',
            'mailer' => config('mail.default'),
            'host'   => config('mail.mailers.smtp.host'),
            'from'   => config('mail.from.address'),
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'error'  => $e->getMessage(),
            'mailer' => config('mail.default'),
            'host'   => config('mail.mailers.smtp.host'),
        ], 500);
    }
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// ── FORGOT / RESET PASSWORD ──
Route::post('/forgot-password', function (Request $request) {
    $request->validate(['email' => 'required|email']);
    $status = Password::sendResetLink($request->only('email'));
    return $status === Password::RESET_LINK_SENT
        ? response()->json(['message' => 'Reset link sent to your email.'])
        : response()->json(['message' => 'Email not found.'], 404);
})->middleware('throttle:5,1')->name('password.email');

Route::post('/reset-password', function (Request $request) {
    $request->validate([
        'token'    => 'required',
        'email'    => 'required|email',
        'password' => 'required|min:8|confirmed',
    ]);
    $status = Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function (User $user, string $password) {
            $user->forceFill([
                'password'       => Hash::make($password),
                'remember_token' => \Illuminate\Support\Str::random(60),
            ])->save();
            event(new PasswordReset($user));
        }
    );
    return $status === Password::PASSWORD_RESET
        ? response()->json(['message' => 'Password reset successfully.'])
        : response()->json(['message' => 'Invalid or expired token.'], 400);
})->name('password.reset');

// ── EMAIL VERIFICATION ──
Route::get('/email/verify/{id}/{hash}', function (Request $request, $id, $hash) {
    $user = User::findOrFail($id);
    if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
        return redirect(env('FRONTEND_URL') . '/email-error');
    }
    if (!$user->hasVerifiedEmail()) {
        $user->markEmailAsVerified();
    }
    return redirect(env('FRONTEND_URL') . '/email-verified');
})->middleware(['signed'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();
    return response()->json(['message' => 'Verification link sent']);
})->middleware(['auth:sanctum', 'throttle:6,1']);

// ── AUTH ONLY (no verified required) ──
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

// ── PROTECTED (verified + plan expiry check) ──
Route::middleware(['auth:sanctum', 'verified', 'check.expiry'])->group(function () {

    Route::post('/generate-content', [GenerationController::class, 'generate']);

    Route::middleware('pro')->group(function () {
        Route::get('/content',           [GenerationController::class, 'history']);
        Route::get('/profile',           [ProfileController::class, 'show']);
        Route::post('/profile',          [ProfileController::class, 'update']);
        Route::get('/templates',         [TemplateController::class, 'index']);
        Route::post('/templates',        [TemplateController::class, 'store']);
        Route::delete('/templates/{id}', [TemplateController::class, 'destroy']);
    });

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::post('/users/{id}/upgrade',  [UserPlanController::class, 'upgradeToPro']);
        Route::post('/users/{id}/extend',   [UserPlanController::class, 'extendPro']);
        Route::post('/users/{id}/downgrade',[UserPlanController::class, 'downgrade']);
    });
});