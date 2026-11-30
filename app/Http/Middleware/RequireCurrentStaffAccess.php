<?php

namespace App\Http\Middleware;

use App\Enums\StaffRole;
use App\Models\User;
use App\Services\StaffAccountService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireCurrentStaffAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $staff = $guard->user();
        if (! $staff instanceof User || ! $staff->hasAnyRole([StaffRole::SuperAdministrator, ...StaffAccountService::assignableRoles()])) {
            return $next($request);
        }

        $revision = StaffAccountService::accessRevision($staff);
        if ($staff->is_active && $guard->viaRemember()) {
            $request->session()->put(StaffAccountService::SESSION_REVISION_KEY, $revision);
        }

        if ($staff->is_active && $request->session()->get(StaffAccountService::SESSION_REVISION_KEY) === $revision) {
            return $next($request);
        }

        $guard->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            abort(401, 'Your staff access changed. Sign in again.');
        }

        return redirect()->route('filament.admin.auth.login');
    }
}
