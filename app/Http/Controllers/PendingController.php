<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Placeholder for a legacy page that has not been converted yet (see MIGRATION_MAP.md).
 * Keeps every sidebar link and redirect working while the conversion is in progress,
 * and makes it obvious which legacy file still needs to be ported.
 */
class PendingController extends Controller
{
    public function __invoke(Request $request)
    {
        $legacy = $request->route()->defaults['legacy'] ?? 'unknown';

        if ($request->expectsJson() || $request->ajax() || $request->isMethod('post')) {
            return response()->json([
                'success' => false,
                'error'   => "'{$legacy}' has not been migrated to Laravel yet.",
                'legacy'  => $legacy,
            ], 501);
        }

        return response()->view('pages.pending', ['legacy' => $legacy, 'activePage' => ''], 501);
    }
}
