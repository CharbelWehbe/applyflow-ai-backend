<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

class UserPlanController extends Controller
{
    /**
     * Upgrade user to Pro (30 days)
     */
    public function upgradeToPro(int $id)
    {
        $user = User::findOrFail($id);

        $user->update([
            'plan' => 'pro',
            'plan_expires_at' => now()->addDays(30),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User upgraded to Pro for 30 days',
            'user' => $user
        ]);
    }

    /**
     * Manually extend Pro (renew subscription)
     */
    public function extendPro(int $id)
    {
        $user = User::findOrFail($id);

        $user->update([
            'plan' => 'pro',
            'plan_expires_at' => $user->plan_expires_at && $user->plan_expires_at->isFuture()
                ? $user->plan_expires_at->addDays(30)
                : now()->addDays(30),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User Pro extended by 30 days',
            'user' => $user
        ]);
    }

    /**
     * Downgrade user manually
     */
    public function downgrade(int $id)
    {
        $user = User::findOrFail($id);

        $user->update([
            'plan' => 'free',
            'plan_expires_at' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User downgraded to free',
        ]);
    }
}