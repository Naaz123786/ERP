<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\Request;

/**
 * add_unit.php — quick create custom measurement units for the company.
 */
class UnitController extends Controller
{
    public function store(Request $request)
    {
        $v = $request->validate([
            'unit_name'  => ['required', 'string', 'max:50'],
            'unit_short' => ['nullable', 'string', 'max:20'],
        ]);

        $unitName = strtoupper(trim($v['unit_name']));
        $unitShort = strtoupper(trim($v['unit_short'] ?? ''));

        if (!empty($unitName)) {
            Unit::firstOrCreate(
                ['unit_name' => $unitName],
                ['unit_short' => $unitShort]
            );
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'ok', 'unit_name' => $unitName, 'unit_short' => $unitShort]);
        }

        return back()->with('success', 'Unit added successfully.');
    }
}
