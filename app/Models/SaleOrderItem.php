<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleOrderItem extends Model
{
    protected $table = 'sale_order_items';
    public $timestamps = false;
    protected $guarded = [];

    public function saleOrder()
    {
        return $this->belongsTo(SaleOrder::class, 'order_id');
    }
}
