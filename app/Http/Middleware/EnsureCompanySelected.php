<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Legacy pages all began with:
 *   if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) { header('Location: login.php'); }
 * Authentication is handled by the `auth` middleware; this handles the company half.
 */
class EnsureCompanySelected
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!session()->has('company_id')) {
            return redirect()->route('company.select');
        }

        return $next($request);
    }
}
