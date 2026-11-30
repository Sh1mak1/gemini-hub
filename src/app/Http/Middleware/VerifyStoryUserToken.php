<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyStoryUserToken
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $configuredToken = config('story.auth_token');

        if (empty($configuredToken)) {
            return response()->json(['error' => 'unauthorized:user'], 401);
        }

        $providedToken = $this->extractToken($request);

        if ($providedToken === null || ! hash_equals((string) $configuredToken, $providedToken)) {
            return response()->json(['error' => 'unauthorized:user'], 401);
        }

        return $next($request);
    }

    private function extractToken(Request $request): ?string
    {
        $authorization = $request->header('Authorization');

        if (is_string($authorization) && preg_match('/Bearer\s+(\S+)/i', $authorization, $matches)) {
            return $matches[1];
        }

        $queryToken = $request->query('token');

        return is_string($queryToken) && $queryToken !== '' ? $queryToken : null;
    }
}
