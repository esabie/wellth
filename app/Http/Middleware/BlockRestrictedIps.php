<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockRestrictedIps
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var list<string> $blocked */
        $blocked = array_values(array_filter(array_map(
            static fn (mixed $ip): string => trim((string) $ip),
            config('shop.blocked_ips', []),
        )));

        $ip = $request->ip();

        if ($ip !== null && in_array($ip, $blocked, true)) {
            abort(Response::HTTP_FORBIDDEN, 'Access is not available.');
        }

        return $next($request);
    }
}
