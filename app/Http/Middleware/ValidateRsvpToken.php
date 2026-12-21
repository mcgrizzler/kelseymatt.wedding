<?php

namespace App\Http\Middleware;

use App\Models\Invite;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateRsvpToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $invite = Invite::findByRsvpKey((string) $request->route('token'));

        if (! $invite) {
            abort(404);
        }

        $request->attributes->set('invite', $invite);

        return $next($request);
    }
}
