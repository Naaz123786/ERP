<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionItem extends Model
{
    protected $table = 'production_items';
    public $timestamps = false;
    protected $guarded = [];

    public function productionEntry()
    {
        return $this->belongsTo(ProductionEntry::class, 'production_id');
    }
}
