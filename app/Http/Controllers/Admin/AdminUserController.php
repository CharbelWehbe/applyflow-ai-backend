<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Generation;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');

        $users = User::query()
            ->when($search, fn($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
            )
            ->withCount('generations')
            ->latest()
            ->paginate(20);

        return response()->json($users);
    }

    public function destroy(int $id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return response()->json([
                'error'   => true,
                'message' => 'Cannot delete an admin user.'
            ], 403);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully.'
        ]);
    }

    public function stats()
    {
        $totalUsers      = User::count();
        $proUsers        = User::where('plan', 'pro')->count();
        $freeUsers       = User::where('plan', 'free')->count();
        $totalGenerations = Generation::count();
        $todayGenerations = Generation::whereDate('created_at', now())->count();
        $proposals       = Generation::where('mode', 'proposal')->count();
        $coverLetters    = Generation::where('mode', 'cover_letter')->count();

        $newUsersThisMonth = User::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $generationsPerDay = Generation::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $newUsersPerDay = User::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json([
            'total_users'        => $totalUsers,
            'pro_users'          => $proUsers,
            'free_users'         => $freeUsers,
            'total_generations'  => $totalGenerations,
            'today_generations'  => $todayGenerations,
            'proposals'          => $proposals,
            'cover_letters'      => $coverLetters,
            'new_users_month'    => $newUsersThisMonth,
            'generations_per_day'=> $generationsPerDay,
            'new_users_per_day'  => $newUsersPerDay,
        ]);
    }
}