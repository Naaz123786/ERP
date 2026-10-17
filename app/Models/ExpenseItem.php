<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseItem extends Model
{
    protected $table = 'expense_items';
    public $timestamps = false;
    protected $guarded = [];

    public function expense()
    {
        return $this->belongsTo(Expense::class, 'expense_id');
    }
}
