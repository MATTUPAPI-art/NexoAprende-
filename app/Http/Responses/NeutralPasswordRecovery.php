<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

class NeutralPasswordRecovery implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public function toResponse($request)
    {
        $message = 'Si existe una cuenta con ese correo, recibirás un enlace para restablecer tu contraseña.';
        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->route('password.request')->with('status', $message);
    }
}
