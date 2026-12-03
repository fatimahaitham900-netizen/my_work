<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePageAccess
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $pageKey): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->canAccessPage($pageKey)) {
            if ($pageKey === 'dashboard' && $user !== null && $request->isMethod('get') && ! $request->expectsJson()) {
                $landingRoute = $user->defaultLandingRouteName();
                if ($landingRoute !== null) {
                    return redirect()->route($landingRoute);
                }
            }

            abort(403, 'ليست لديك صلاحية الوصول إلى هذه الصفحة.');
        }

        return $next($request);
    }
}
