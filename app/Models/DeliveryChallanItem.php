<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryChallanItem extends Model
{
    protected $table = 'delivery_challan_items';
    public $timestamps = false;
    protected $guarded = [];

    public function deliveryChallan()
    {
        return $this->belongsTo(DeliveryChallan::class, 'challan_id');
    }
}
