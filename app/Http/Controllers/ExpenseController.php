<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Company;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $companyId = session('company_id');
        $userId    = auth()->id();

        $userCompanies = Company::where('user_id', $userId)->orderBy('company_name')->get();
        $companyIds    = $userCompanies->pluck('id')->toArray() ?: [$companyId];

        $firm = $request->input('firm', (string)$companyId);
        if ($firm !== 'all' && in_array((int)$firm, $companyIds)) {
            $filterIds = [(int)$firm];
        } else {
            $firm      = 'all';
            $filterIds = $companyIds;
        }

        // Categories with totals
        $categories = ExpenseCategory::whereIn('company_id', $filterIds)
            ->withSum(['expenses' => fn($q) => $q->whereIn('company_id', $filterIds)], 'total_amount')
            ->orderBy('category_name')
            ->get();

        $selectedCategoryId = (int)$request->input('category', $categories->first()?->id ?? 0);
        $selectedCategory   = $categories->firstWhere('id', $selectedCategoryId);

        // Expenses for selected category
        $expenses = collect();
        if ($selectedCategory) {
            $expenses = Expense::with('party')
                ->whereIn('company_id', $filterIds)
                ->where('category_id', $selectedCategoryId)
                ->orderByDesc('expense_date')
                ->orderByDesc('id')
                ->get();
        }

        $totalExpenses = $expenses->sum('total_amount');

        return view('expenses.list', compact(
            'categories', 'selectedCategory', 'selectedCategoryId',
            'expenses', 'totalExpenses', 'userCompanies', 'firm', 'companyId'
        ));
    }

    public function create(Request $request)
    {
        $companyId = session('company_id');
        $id        = $request->input('id');
        $expense   = $id ? Expense::with('items')->where('company_id', $companyId)->findOrFail($id) : null;
        $categories = ExpenseCategory::where('company_id', $companyId)->orderBy('category_name')->get();

        return view('expenses.form', compact('expense', 'categories'));
    }

    public function store(Request $request)
    {
        $companyId = session('company_id');
        $v = $request->validate([
            'category_id'  => ['required', 'integer'],
            'expense_date' => ['required', 'date'],
            'total_amount' => ['required', 'numeric'],
            'expense_no'   => ['nullable', 'string', 'max:255'],
            'payment_type' => ['nullable', 'string', 'max:60'],
            'description'  => ['nullable', 'string'],
            'notes'        => ['nullable', 'string'],
            'round_off'    => ['nullable', 'numeric'],
            'is_gst'       => ['nullable', 'boolean'],
        ]);

        $data = [
            'category_id'  => $v['category_id'],
            'expense_date' => $v['expense_date'],
            'total_amount' => $v['total_amount'],
            'expense_no'   => $v['expense_no'] ?? null,
            'payment_type' => $v['payment_type'] ?? 'Cash',
            'description'  => $v['description'] ?? $v['notes'] ?? null,
            'round_off'    => $v['round_off'] ?? 0,
            'is_gst'       => $request->has('is_gst') ? 1 : 0,
        ];

        $expId = $request->input('expense_id');
        if ($expId) {
            $expense = Expense::where('company_id', $companyId)->findOrFail((int)$expId);
            $expense->update($data);
        } else {
            $expense = Expense::create($data + ['company_id' => $companyId, 'user_id' => auth()->id()]);
        }

        if ($request->has('items') && is_array($request->items)) {
            $expense->items()->delete();
            foreach ($request->items as $item) {
                if (!empty($item['item_name']) || !empty($item['price_per_unit'])) {
                    $expense->items()->create([
                        'item_name'      => $item['item_name'] ?? '',
                        'qty'            => $item['qty'] ?? 1,
                        'unit'           => $item['unit'] ?? 'NONE',
                        'price_per_unit' => $item['price_per_unit'] ?? 0,
                        'price_tax_type' => $item['price_tax_type'] ?? 'Without Tax',
                        'tax_rate'       => $item['tax_rate'] ?? 'NONE',
                        'tax_amount'     => $item['tax_amount'] ?? 0,
                        'row_amount'     => $item['row_amount'] ?? 0,
                    ]);
                }
            }
        }

        if ($request->input('action') === 'save_and_new') {
            return redirect()->route('expense-new')->with('success', 'Expense saved successfully.');
        }

        return redirect()->route('expenses-list', ['saved' => 1]);
    }
}
