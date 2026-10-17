<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentInSplit extends Model
{
    protected $table = 'payment_in_splits';
    public $timestamps = false;
    protected $guarded = [];
}
