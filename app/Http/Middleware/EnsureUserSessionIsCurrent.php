<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserSessionIsCurrent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        $sessionVersion = (int) $request->session()->get('auth.user_session_version', 0);
        $suspended = $user->status === UserStatus::Suspended;

        if (! $suspended && $sessionVersion === (int) $user->session_version) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'email' => $suspended
                ? 'Ce compte est suspendu. Contactez un administrateur.'
                : 'Votre session a été révoquée. Veuillez vous reconnecter.',
        ]);
    }
}
