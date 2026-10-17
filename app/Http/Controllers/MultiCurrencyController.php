<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MultiCurrencyController extends Controller
{
    public function index(Request $request)
    {
        $currencies = [
            ['code' => 'INR', 'name' => 'Indian Rupee (₹)', 'symbol' => '₹', 'rate' => 1.00, 'is_default' => true],
            ['code' => 'USD', 'name' => 'US Dollar ($)', 'symbol' => '$', 'rate' => 83.50, 'is_default' => false],
            ['code' => 'EUR', 'name' => 'Euro (€)', 'symbol' => '€', 'rate' => 90.20, 'is_default' => false],
            ['code' => 'AED', 'name' => 'UAE Dirham (AED)', 'symbol' => 'AED', 'rate' => 22.75, 'is_default' => false],
            ['code' => 'GBP', 'name' => 'British Pound (£)', 'symbol' => '£', 'rate' => 105.40, 'is_default' => false],
        ];

        return view('settings.multi-currency', compact('currencies'));
    }
}
