<?php

namespace App\Http\Responses\Fortify;

use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Fortify\Http\Responses\LoginResponse as FortifyLoginResponse;

class LoginResponse extends FortifyLoginResponse
{
    public function toResponse($request)
    {
        $this->storeSessionVersion($request);

        return parent::toResponse($request);
    }

    private function storeSessionVersion(Request $request): void
    {
        $user = $request->user();

        if ($user instanceof User) {
            $request->session()->put('auth.user_session_version', $user->session_version);
        }
    }
}
