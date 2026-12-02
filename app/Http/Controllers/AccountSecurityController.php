<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountSecurityController extends Controller
{
    public function closeOtherSessions(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['password' => ['required', 'string', 'current_password']]);
        Auth::logoutOtherDevices($credentials['password']);
        $user = $request->user();
        $user->setRememberToken(Str::random(60));
        $user->save();
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))
                ->where('user_id', $user->id)->where('id', '<>', $request->session()->getId())->delete();
        }
        return redirect()->route('account.security')->with('status', 'Se cerraron las demás sesiones.');
    }
}
