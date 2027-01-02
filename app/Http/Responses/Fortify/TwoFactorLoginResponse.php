<?php

namespace App\Http\Responses\Fortify;

use App\Models\User;
use Laravel\Fortify\Http\Responses\TwoFactorLoginResponse as FortifyTwoFactorLoginResponse;

class TwoFactorLoginResponse extends FortifyTwoFactorLoginResponse
{
    public function toResponse($request)
    {
        $user = $request->user();

        if ($user instanceof User) {
            $request->session()->put('auth.user_session_version', $user->session_version);
        }

        return parent::toResponse($request);
    }
}
