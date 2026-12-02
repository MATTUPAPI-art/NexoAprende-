<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

class AuthenticateAccountSession extends AuthenticateSession
{
    public function handle($request, Closure $next)
    {
        $guard = $this->auth->guard();
        if ($guard instanceof SessionGuard && $request instanceof Request
            && $request->hasSession() && $request->user()
            && $request->session()->has($guard->getName())
            && !$request->session()->has('password_hash_'.$this->auth->getDefaultDriver())) {
            $this->logout($request);
        }
        return parent::handle($request, $next);
    }
}
