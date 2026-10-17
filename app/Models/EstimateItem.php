<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstimateItem extends Model
{
    protected $table = 'estimate_items';
    public $timestamps = false;
    protected $guarded = [];

    public function estimate()
    {
        return $this->belongsTo(Estimate::class, 'estimate_id');
    }
}
