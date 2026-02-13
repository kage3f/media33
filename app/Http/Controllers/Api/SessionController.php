<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;

class SessionController extends Controller
{
    public function store(Request $request)
    {
        $name = $request->input('name') ?? 'Server-' . Str::random(6);

        $session = Session::create([
            'id' => (string) Str::uuid(),
            'name' => $name,
            'token' => Str::random(32),
            'expires_at' => Carbon::now()->addHours(24),
            'status' => 'active'
        ]);

        $joinUrl = url("/join/{$session->name}?token={$session->token}");

        return response()->json([
            'session_id' => $session->id,
            'name' => $session->name,
            'token' => $session->token,
            'join_url' => $joinUrl,
            'expires_at' => $session->expires_at,
        ]);
    }
}
