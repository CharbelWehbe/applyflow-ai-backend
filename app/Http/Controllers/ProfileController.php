<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Profile;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'error' => true,
                'message' => 'Unauthorized'
            ], 401);
        }

        $profile = Profile::firstOrCreate(
            ['user_id' => $user->id],
            []
        );

        return response()->json([
            'error' => false,
            'profile' => $profile
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();


        $data = $request->validate([
            'title' => 'nullable|string',
            'bio' => 'nullable|string',
            'years_experience' => 'nullable|integer',
            'hourly_rate' => 'nullable|string',
            'tone' => 'nullable|string',
            'portfolio_links' => 'nullable|array'
        ]);

        // Force default values for non-nullable columns
$data['years_experience'] = $data['years_experience'] ?? 0;


$profile = Profile::updateOrCreate(
    ['user_id' => $user->id],
    array_merge($data, ['user_id' => $user->id])
);

        $profile = Profile::updateOrCreate(
            ['user_id' => $user->id],
            $data
        );

        return response()->json([
            'error' => false,
            'profile' => $profile
        ]);
    }
}