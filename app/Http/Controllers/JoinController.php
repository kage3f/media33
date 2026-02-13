<?php

namespace App\Http\Controllers;

use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Http\Request;

class JoinController extends Controller
{
    public function show(Request $request, $sessionId)
    {
        $token = $request->query('token');
        if (!$token) {
            abort(404);
        }

        $session = Session::where('id', $sessionId)
            ->where('token', $token)
            ->where('status', 'active')
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if (!$session) {
            abort(404, 'Sessão inválida ou expirada');
        }

        return view('join', [
            'sessionId' => $sessionId,
            'token' => $token,
        ]);
    }
}
