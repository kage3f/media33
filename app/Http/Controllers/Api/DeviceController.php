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
    public function join(Request $request, $name)
    {
        $session = Session::where('name', $name)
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
            'device_name' => $request->input('device_name'),
            'device_type' => $request->input('device_type'),
            'last_connected_at' => Carbon::now(),
        ]);

        return response()->json([
            'device_token' => $deviceToken,
            'session_id' => $session->id,
        ]);
    }

    public function index(Request $request)
    {
        $deviceToken = $request->header('X-Device-Token') ?? $request->query('device_token');
        if (!$deviceToken) {
            return response()->json(['message' => 'Device token missing'], 401);
        }

        $currentDevice = Device::where('device_token', $deviceToken)->first();
        if (!$currentDevice) {
            return response()->json(['message' => 'Invalid device'], 401);
        }

        $devices = Device::where('session_id', $currentDevice->session_id)
            ->where('last_connected_at', '>', Carbon::now()->subMinutes(60)) // Active in last hour
            ->get();

        return response()->json($devices);
    }
}
