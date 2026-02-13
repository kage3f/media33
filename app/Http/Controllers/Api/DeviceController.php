<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Session;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;

class DeviceController extends Controller
{
    public function join(Request $request, $sessionId)
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        $session = Session::where('id', $sessionId)
            ->where('token', $request->token)
            ->where('status', 'active')
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if (!$session) {
            return response()->json(['message' => 'Invalid or expired session'], 404);
        }

        $deviceToken = Str::random(60);
        $device = Device::create([
            'session_id' => $session->id,
            'device_token' => $deviceToken,
            'last_connected_at' => Carbon::now(),
        ]);

        return response()->json([
            'device_token' => $deviceToken,
            'session_id' => $session->id,
        ]);
    }
}
