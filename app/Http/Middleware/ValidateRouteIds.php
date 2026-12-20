<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateRouteIds
{
    /**
     * Route parameters representing database model IDs.
     */
    private const ROUTE_ID_PARAMETERS = [
        'user',
        'exercise',
        'chapter',
        'solution',
        'comment',
    ];

    /**
     * PostgreSQL signed BIGINT maximum.
     */
    private const BIGINT_MAX = '9223372036854775807';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::ROUTE_ID_PARAMETERS as $parameter) {
            $id = $request->route($parameter);

            // This route doesn't contain this parameter.
            if ($id === null) {
                continue;
            }

            // Only compare scalar numeric IDs.
            if (!is_string($id) && !is_int($id)) {
                continue;
            }

            $id = (string) $id;

            if (!ctype_digit($id)) {
                continue;
            }

            if (bccomp($id, self::BIGINT_MAX) > 0) {
                abort(404);
            }
        }

        return $next($request);
    }
}
