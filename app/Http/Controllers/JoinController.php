<?php

namespace App\Http\Controllers;

use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Http\Request;

class JoinController extends Controller
{
    public function show(Request $request, $name)
    {
        $session = Session::where('name', $name)
            ->where('status', 'active')
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if (!$session) {
            abort(404, 'Server not found or expired.');
        }

        return view('join', [
            'name' => $name,
            'token' => $session->token,
        ]);
    }
}
