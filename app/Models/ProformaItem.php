<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProformaItem extends Model
{
    protected $table = 'proforma_items';
    public $timestamps = false;
    protected $guarded = [];

    public function proforma()
    {
        return $this->belongsTo(Proforma::class, 'proforma_id');
    }
}
