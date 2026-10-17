<?php

namespace App\Http\Controllers;

use App\Models\Salesman;
use App\Models\SalesmanLocation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesmanController extends Controller
{
    /**
     * salesmen_master.php — Salesmen Master Management Hub
     */
    public function index(Request $request)
    {
        $companyId  = session('company_id');
        $search     = trim($request->input('search', ''));
        $status     = $request->input('status', 'all');
        $activePage = 'salesmen';

        $query = Salesman::with('latestLocation')
            ->where('company_id', $companyId);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%")
                  ->orWhere('pin_code', 'LIKE', "%{$search}%");
            });
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $salesmen = $query->orderBy('name', 'asc')->get();

        $today = Carbon::today()->toDateString();
        $totalCount    = Salesman::where('company_id', $companyId)->count();
        $activeCount   = Salesman::where('company_id', $companyId)->where('status', 'active')->count();
        $inactiveCount = Salesman::where('company_id', $companyId)->where('status', 'inactive')->count();
        $liveTodayCount = SalesmanLocation::where('company_id', $companyId)
            ->where('date_only', $today)
            ->distinct('salesman_id')
            ->count('salesman_id');

        return view('salesmen.master', compact(
            'salesmen', 'search', 'status',
            'totalCount', 'activeCount', 'inactiveCount', 'liveTodayCount',
            'activePage'
        ));
    }

    /**
     * Store a new salesman
     */
    public function store(Request $request)
    {
        $companyId = session('company_id');

        $validated = $request->validate([
            'name'     => 'required|string|max:100',
            'phone'    => 'nullable|string|max:20',
            'pin_code' => 'nullable|string|max:10',
            'status'   => 'nullable|string|in:active,inactive',
        ]);

        Salesman::create([
            'company_id' => $companyId,
            'name'       => $validated['name'],
            'phone'      => $validated['phone'] ?? null,
            'pin_code'   => $validated['pin_code'] ?? null,
            'status'     => $validated['status'] ?? 'active',
        ]);

        return redirect()->route('salesmen-master')->with('success', 'Salesman added successfully.');
    }

    /**
     * Update an existing salesman
     */
    public function update(Request $request, $id)
    {
        $companyId = session('company_id');
        $salesman  = Salesman::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'name'     => 'required|string|max:100',
            'phone'    => 'nullable|string|max:20',
            'pin_code' => 'nullable|string|max:10',
            'status'   => 'nullable|string|in:active,inactive',
        ]);

        $salesman->update([
            'name'     => $validated['name'],
            'phone'    => $validated['phone'] ?? null,
            'pin_code' => $validated['pin_code'] ?? null,
            'status'   => $validated['status'] ?? 'active',
        ]);

        return redirect()->route('salesmen-master')->with('success', 'Salesman updated successfully.');
    }

    /**
     * Delete a salesman
     */
    public function destroy($id)
    {
        $companyId = session('company_id');
        $salesman  = Salesman::where('company_id', $companyId)->findOrFail($id);

        // Delete locations first
        SalesmanLocation::where('company_id', $companyId)->where('salesman_id', $salesman->id)->delete();
        $salesman->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('salesmen-master')->with('success', 'Salesman and tracking history removed.');
    }

    /**
     * salesmen_tracking.php — Live GPS Map & Route Tracking
     */
    public function tracking(Request $request)
    {
        $companyId  = session('company_id');
        $salesmanId = $request->input('salesman_id');
        $date       = $request->input('date', Carbon::today()->toDateString());
        $activePage = 'salesmen';

        $salesmen = Salesman::where('company_id', $companyId)
            ->where('status', 'active')
            ->orderBy('name', 'asc')
            ->get();

        $selectedSalesman = null;
        if ($salesmanId) {
            $selectedSalesman = Salesman::where('company_id', $companyId)->find($salesmanId);
        } elseif ($salesmen->isNotEmpty()) {
            $selectedSalesman = $salesmen->first();
            $salesmanId = $selectedSalesman->id;
        }

        $locations = collect();
        if ($salesmanId) {
            $locations = SalesmanLocation::where('company_id', $companyId)
                ->where('salesman_id', $salesmanId)
                ->where('date_only', $date)
                ->orderBy('tracked_at', 'asc')
                ->get();
        }

        return view('salesmen.tracking', compact(
            'salesmen', 'selectedSalesman', 'salesmanId', 'date', 'locations', 'activePage'
        ));
    }

    /**
     * salesman_device.php — Salesman Mobile GPS Tracker Screen
     */
    public function device(Request $request)
    {
        $companyId  = session('company_id');
        $salesmanId = $request->input('id');
        $activePage = 'salesmen';

        $salesman = null;
        if ($salesmanId) {
            $salesman = Salesman::where('company_id', $companyId)->find($salesmanId);
        }

        $allSalesmen = Salesman::where('company_id', $companyId)
            ->where('status', 'active')
            ->orderBy('name', 'asc')
            ->get();

        return view('salesmen.device', compact('salesman', 'allSalesmen', 'activePage'));
    }

    /**
     * api_tracking.php — GPS Ping API for Salesman Device
     */
    public function apiTracking(Request $request)
    {
        $salesmanId = $request->input('salesman_id');
        $lat        = $request->input('lat');
        $lng        = $request->input('lng');
        $status     = $request->input('status', 'online');
        $companyId  = session('company_id');

        if (!$salesmanId || !$lat || !$lng) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Missing salesman_id, lat, or lng parameter.',
            ], 422);
        }

        $salesman = Salesman::find($salesmanId);
        if (!$salesman) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Salesman not found.',
            ], 404);
        }

        $effectiveCompanyId = $companyId ?? $salesman->company_id;

        $log = SalesmanLocation::create([
            'company_id'    => $effectiveCompanyId,
            'salesman_id'   => $salesman->id,
            'salesman_name' => $salesman->name,
            'lat'           => $lat,
            'lng'           => $lng,
            'status'        => $status,
            'tracked_at'    => now(),
            'date_only'     => now()->toDateString(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Location logged successfully.',
            'id'      => $log->id,
            'time'    => now()->format('H:i:s'),
        ]);
    }
}
