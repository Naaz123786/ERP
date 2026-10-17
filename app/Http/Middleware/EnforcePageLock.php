<?php

namespace App\Http\Middleware;

use App\Models\PageLock;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Port of includes/page_lock_protect.php enforce_page_lock($key).
 * Usage in routes:  ->middleware('page.lock:purchase')
 *
 * A page can be PIN-locked per company. Once unlocked it stays unlocked in the session,
 * but a plain browser refresh of the same URL re-locks every page (legacy behaviour).
 */
class EnforcePageLock
{
    public function handle(Request $request, Closure $next, string $pageKey): Response
    {
        $isAjax = $request->ajax() || $request->expectsJson();

        if (!$isAjax && $request->isMethod('GET')) {
            $current = $request->getRequestUri();
            if (session('global_last_url') === $current) {
                session(['page_unlocked' => []]);   // refresh => lock everything again
            }
            session(['global_last_url' => $current]);
        }

        if (data_get(session('page_unlocked', []), $pageKey) === true) {
            return $next($request);
        }

        try {
            $locked = PageLock::where('page_key', $pageKey)->exists();   // company scope is automatic
        } catch (\Throwable $e) {
            $locked = false;   // never block the app if the lookup itself fails (legacy behaviour)
        }

        if ($locked) {
            return redirect()->route('dashboard', [
                'lock'   => $pageKey,
                'return' => $request->getRequestUri(),
            ]);
        }

        return $next($request);
    }
}
