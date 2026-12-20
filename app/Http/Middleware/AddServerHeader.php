<?php

namespace App\Http\Middleware;

use App\Support\ServerIdentity;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddServerHeader
{
    /**
     * Handle an incoming request and attach stateless observability headers.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Served-By', ServerIdentity::name());
        $response->headers->set('X-Media-Disk', ServerIdentity::mediaDisk());

        return $response;
    }
}
