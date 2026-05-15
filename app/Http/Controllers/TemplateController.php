<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Template; // ✅ IMPORTANT

class TemplateController extends Controller
{
    public function index(Request $request)
    {
        return Template::where('user_id', $request->user()->id)->get();
    }

    public function store(Request $request)
    {
          $user = $request->user();

        $data = $request->validate([
            'name' => 'required|string',
            'content' => 'required|string'
        ]);

        return Template::create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'content' => $data['content']
        ]);
    }

    public function destroy(Request $request, $id)
    {
        Template::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->delete();

        return response()->json([
            'message' => 'Deleted successfully'
        ]);
    }
}