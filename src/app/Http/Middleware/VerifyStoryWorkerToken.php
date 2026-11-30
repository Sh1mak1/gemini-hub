<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyStoryWorkerToken
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $configuredToken = config('story.worker_token');

        if (empty($configuredToken)) {
            return response()->json(['error' => 'unauthorized:worker'], 401);
        }

        $providedToken = $request->header('X-Worker-Token');

        if (! is_string($providedToken) || $providedToken === '' || ! hash_equals((string) $configuredToken, $providedToken)) {
            return response()->json(['error' => 'unauthorized:worker'], 401);
        }

        return $next($request);
    }
}
