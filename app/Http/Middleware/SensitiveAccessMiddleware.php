<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SensitiveAccessMiddleware
{
    public function handle(Request $request, Closure $next, string $scope): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Akses ditolak.');
        }

        $allowed = match ($scope) {
            'payroll' => $user->canAccessPayroll(),
            'biometrics' => $user->canAccessBiometrics(),
            default => false,
        };

        if (! $allowed) {
            abort(403, 'Anda tidak memiliki otorisasi eksplisit untuk mengakses data sensitif ini.');
        }

        return $next($request);
    }
}
