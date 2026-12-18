<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a list page's filters (its query string) in the session, so coming
 * back to the page without a query - via the sidebar, a Back link, or after
 * opening a record - shows the same filtered list again.
 *
 *   - GET with a query string  -> remembered (minus one-off keys like export).
 *     Filter forms send a hidden filtered=1, so clearing every filter still
 *     counts as a query (and is remembered) instead of restoring the old one.
 *   - GET with no query string -> redirected to the remembered query, if any.
 *   - GET with ?reset=1        -> forgotten, then redirected without "reset"
 *                                 (other keys such as view=table are kept).
 *
 * Runs in the web group for the list pages in ROUTES (add a route name there to
 * opt a page in); can also be put on a route with ->middleware('remember.filters').
 */
class RememberFilters
{
    /** List pages whose filters are remembered. */
    public const ROUTES = [
        'employees.index',
        'audit-logs.index',
        'job-descriptions.index',
        'organization-chart.index',
        'competency-gap-analysis.index',
        'email-logs.index',
        'skill-matrix.index',
        'training.calendar',
        'training.records.index',
        'training.programs.index',
        'reports.assessment-history',
        'overtime.index',
        'admin.users.index',
        'development-plans.index',
        'certificates.index',
        'certificates.recertification',
    ];

    /** Query keys that are actions, not filters, and are never remembered. */
    private const IGNORED = ['export', 'reset'];

    public function handle(Request $request, Closure $next, string $mode = 'listed'): Response
    {
        if ($mode === 'listed' && ! in_array($request->route()?->getName(), self::ROUTES, true)) {
            return $next($request);
        }

        if (! $request->isMethod('GET') || $request->expectsJson() || ! $request->hasSession()) {
            return $next($request);
        }

        $key = 'remembered_filters.'.(($request->route()?->getName() ?? $request->path()));
        $query = $request->query();

        if ($request->has('reset')) {
            $request->session()->forget($key);
            $request->session()->reflash();

            return redirect()->to($this->url($request, collect($query)->except('reset')->all()));
        }

        if ($query === []) {
            $saved = $request->session()->get($key);

            if (! is_array($saved) || $saved === []) {
                return $next($request);
            }

            // Keep flash messages (e.g. "Employee removed.") for the page we redirect to.
            $request->session()->reflash();

            return redirect()->to($this->url($request, $saved));
        }

        $remember = collect($query)->except(self::IGNORED)->all();
        if ($remember !== []) {
            $request->session()->put($key, $remember);
        }

        return $next($request);
    }

    private function url(Request $request, array $query): string
    {
        return $request->url().($query === [] ? '' : '?'.http_build_query($query));
    }
}
