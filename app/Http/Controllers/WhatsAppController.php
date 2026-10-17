<?php

namespace App\Http\Controllers;

use App\Models\Party;
use App\Models\WhatsAppSendLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class WhatsAppController extends Controller
{
    /**
     * Display WhatsApp Connect dashboard & chat center.
     */
    public function index(Request $request)
    {
        $companyId = Auth::user()->company_id ?? 1;

        $rawParties = DB::select("
            SELECT p.id, p.party_name, p.phone_number,
                COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = p.id AND company_id = p.company_id),0) AS receivable,
                COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = p.id AND company_id = p.company_id),0) AS payable
            FROM parties p
            WHERE p.company_id = ?
            ORDER BY p.party_name ASC
        ", [$companyId]);

        $partiesList = [];
        foreach ($rawParties as $p) {
            $partiesList[] = [
                'id' => $p->id,
                'name' => $p->party_name,
                'phone' => $p->phone_number ?? '',
                'balance' => (float) $p->receivable - (float) $p->payable,
            ];
        }

        if (empty($partiesList)) {
            $partiesList[] = [
                'id' => 'sample_1',
                'name' => 'Ganesh (Sample)',
                'phone' => '9157723190',
                'balance' => 15550.00
            ];
        }

        $totalPartiesCount = count($partiesList);
        $withPhoneCount = count(array_filter($partiesList, fn($p) => !empty($p['phone'])));
        $totalOwedSum = array_sum(array_map(fn($p) => max(0, $p['balance']), $partiesList));

        $partyLogs = [];
        try {
            $logs = WhatsAppSendLog::where('company_id', $companyId)
                ->orderBy('created_at', 'asc')
                ->get();

            foreach ($logs as $log) {
                $pid = $log->party_id;
                if (!isset($partyLogs[$pid])) {
                    $partyLogs[$pid] = [];
                }
                $partyLogs[$pid][] = [
                    'party_id' => $log->party_id,
                    'message_type' => $log->message_type,
                    'invoice_number' => $log->invoice_number,
                    'amount' => $log->amount,
                    'sent_at' => $log->created_at,
                ];
            }
        } catch (\Exception $e) {
            // Graceful fallback
        }

        return view('whatsapp.index', compact(
            'partiesList',
            'partyLogs',
            'totalPartiesCount',
            'withPhoneCount',
            'totalOwedSum',
            'companyId'
        ));
    }

    /**
     * Send message through Render WhatsApp API.
     */
    public function queue(Request $request)
    {
        $companyId = Auth::user()->company_id ?? 1;
        $phone = $request->input('phone');
        $message = $request->input('message');

        if (!$phone || !$message) {
            return response('Invalid request parameters', 400);
        }

        $apiUrl = 'https://success-whatsapp-api-b55x.onrender.com/api/send-message';
        $apiSecret = 'SUCCESS_ERP_SECRET_KEY_2026';

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $apiSecret,
            ])->timeout(15)->post($apiUrl, [
                'companyId' => (string)$companyId,
                'phone' => $phone,
                'message' => $message,
            ]);

            if ($response->successful()) {
                return response('Success', 200);
            } else {
                return response('Error sending message: ' . $response->body(), 500);
            }
        } catch (\Exception $e) {
            return response('Error sending message: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Log sent WhatsApp messages.
     */
    public function logSend(Request $request)
    {
        $companyId = Auth::user()->company_id ?? 1;
        $partyName = trim($request->input('party_name', ''));

        if ($partyName === '') {
            return response()->json(['ok' => false, 'error' => 'Missing party name'], 422);
        }

        try {
            WhatsAppSendLog::create([
                'company_id' => $companyId,
                'party_id' => $request->input('party_id') ? (int)$request->input('party_id') : null,
                'party_name' => $partyName,
                'phone_number' => $request->input('phone_number'),
                'message_type' => $request->input('message_type', 'reminder') === 'invoice' ? 'invoice' : 'reminder',
                'sale_id' => $request->input('sale_id') ? (int)$request->input('sale_id') : null,
                'invoice_number' => $request->input('invoice_number'),
                'amount' => $request->input('amount') ? (float)$request->input('amount') : null,
            ]);

            return response()->json(['ok' => true]);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'error' => 'Could not log send'], 500);
        }
    }

    /**
     * Manage WhatsApp templates.
     */
    public function templatesApi(Request $request)
    {
        $companyId = Auth::user()->company_id ?? 1;
        $action = $request->input('action', $request->query('action', ''));

        if ($action === 'get') {
            $templates = DB::table('whatsapp_templates')
                ->where('company_id', $companyId)
                ->orderBy('id', 'desc')
                ->get(['id', 'name', 'text']);
            return response()->json($templates);
        }

        if ($action === 'save') {
            $name = trim($request->input('name', ''));
            $text = trim($request->input('text', ''));

            if ($name && $text) {
                $id = DB::table('whatsapp_templates')->insertGetId([
                    'company_id' => $companyId,
                    'name' => $name,
                    'text' => $text,
                ]);
                return response()->json(['status' => 'success', 'id' => $id]);
            }
            return response()->json(['status' => 'error', 'message' => 'Missing data']);
        }

        if ($action === 'delete') {
            $id = (int)$request->input('id', 0);
            if ($id) {
                DB::table('whatsapp_templates')
                    ->where('id', $id)
                    ->where('company_id', $companyId)
                    ->delete();
                return response()->json(['status' => 'success']);
            }
        }

        return response()->json(['status' => 'error', 'message' => 'Invalid action']);
    }

    /**
     * Keepalive cron endpoint for Render API.
     */
    public function cron()
    {
        $apiUrl = 'https://success-whatsapp-api-b55x.onrender.com';
        try {
            Http::timeout(10)->get($apiUrl);
        } catch (\Exception $e) {
            // Ignore
        }
        return response('OK', 200);
    }

    /**
     * Log out WhatsApp session from Render API service.
     */
    public function logout(Request $request)
    {
        $companyId = Auth::user()->company_id ?? 1;
        $apiUrl = 'https://success-whatsapp-api-b55x.onrender.com/session/logout/' . $companyId;
        $apiSecret = 'SUCCESS_ERP_SECRET_KEY_2026';

        try {
            Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiSecret,
            ])->timeout(10)->delete($apiUrl);
        } catch (\Exception $e) {
            try {
                Http::withHeaders([
                    'Authorization' => 'Bearer ' . $apiSecret,
                ])->timeout(10)->post($apiUrl);
            } catch (\Exception $e2) {
                // Ignore failure on logout call
            }
        }

        return response('Success', 200);
    }
}
